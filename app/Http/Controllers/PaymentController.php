<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Payments\CompletePayment;
use App\Domain\Payments\CmiGateway;
use App\Domain\Payments\PaymentException;
use App\Domain\Payments\PaymentService;
use App\Domain\Payments\StripeGateway;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class PaymentController extends Controller
{
    /** Le client clique « Payer l'acompte » depuis sa page de réservation. */
    public function start(Request $request, string $reference, PaymentService $service): View|RedirectResponse
    {
        $booking = Booking::query()->where('reference', $reference)->with('guest')->firstOrFail();
        abort_unless(is_string($t = $request->query('t')) && hash_equals($booking->public_token, $t), 404);
        $back = lroute('booking.show', ['reference' => $booking->reference, 't' => $booking->public_token]);
        if (! $service->canPay($booking)) {
            return redirect()->to($back);
        }

        $provider = (string) $service->provider();
        /** @var Payment $payment */
        $payment = $booking->payments()->forceCreate([
            'booking_id' => $booking->id, 'provider' => $provider, 'order_id' => $booking->reference.'-'.Str::upper(Str::random(6)),
            'amount_cents' => $service->depositCents($booking), 'currency' => $booking->currency, 'status' => 'pending',
        ]);

        if ($provider === 'stripe') {
            try {
                $session = StripeGateway::fromConfig()->createCheckout($payment, __('Acompte réservation :ref', ['ref' => $booking->reference]),
                    $booking->guest->email, $back.'&paiement=ok', $back.'&paiement=annule', app()->getLocale());
            } catch (PaymentException $e) {
                $payment->forceFill(['status' => 'failed'])->save();

                return redirect()->to($back)->with('payment_error', __($e->getMessage()));
            }
            $payment->forceFill(['provider_ref' => $session['id']])->save();

            return redirect()->away($session['url']);
        }

        $cmi = CmiGateway::fromConfig();

        return view('payments.cmi-redirect', [
            'action' => $cmi->gatewayUrl(),
            'fields' => $cmi->formFields($payment, ['email' => $booking->guest->email, 'name' => $booking->guest->full_name, 'phone' => $booking->guest->phone],
                $back.'&paiement=ok', $back.'&paiement=echec', route('payments.cmi.callback'), app()->getLocale()),
        ]);
    }

    /** Callback serveur à serveur de CMI. Réponse attendue : « ACTION=POSTAUTH » (accepté) ou « APPROVED »/« FAILURE ». */
    public function cmiCallback(Request $request, CompletePayment $complete): Response
    {
        $params = $request->except([]);
        $cmi = CmiGateway::fromConfig();
        if (! $cmi->isConfigured() || ! $cmi->verify($params)) {
            Log::warning('CMI callback: signature invalide', ['oid' => $params['oid'] ?? null]);

            return response('FAILURE', 200);
        }
        $ok = ($params['ProcReturnCode'] ?? '') === '00' && strtolower((string) ($params['Response'] ?? '')) === 'approved';
        $amount = (int) round(((float) str_replace(',', '.', (string) ($params['amount'] ?? '0'))) * 100);
        $safe = array_intersect_key($params, array_flip(['oid', 'Response', 'ProcReturnCode', 'TransId', 'AuthCode', 'amount', 'ErrMsg', 'mdStatus']));

        try {
            $complete->handle((string) ($params['oid'] ?? ''), $ok, $amount, isset($params['TransId']) ? 'cmi:'.$params['TransId'] : null, $safe);
        } catch (PaymentException $e) {
            Log::warning('CMI callback refusé', ['oid' => $params['oid'] ?? null, 'raison' => $e->getMessage()]);

            return response('FAILURE', 200);
        }

        return response($ok ? 'ACTION=POSTAUTH' : 'APPROVED', 200);
    }

    public function stripeWebhook(Request $request, CompletePayment $complete): Response
    {
        $stripe = StripeGateway::fromConfig();
        $payload = $request->getContent();
        if (! $stripe->isConfigured() || ! $stripe->verifyWebhook($payload, (string) $request->header('Stripe-Signature'))) {
            return response('signature', 400);
        }
        $event = json_decode($payload, true);
        $type = $event['type'] ?? '';
        $obj = $event['data']['object'] ?? [];
        if (! in_array($type, ['checkout.session.completed', 'checkout.session.expired', 'checkout.session.async_payment_failed'], true)) {
            return response('ignored', 200);
        }
        $ok = $type === 'checkout.session.completed' && ($obj['payment_status'] ?? '') === 'paid';

        try {
            $complete->handle((string) ($obj['client_reference_id'] ?? ''), $ok, (int) ($obj['amount_total'] ?? 0),
                isset($obj['id']) ? 'stripe:'.$obj['id'] : null, ['session' => $obj['id'] ?? null, 'payment_status' => $obj['payment_status'] ?? null, 'type' => $type]);
        } catch (PaymentException $e) {
            Log::warning('Stripe webhook refusé', ['raison' => $e->getMessage()]);

            return response('refused', 200); // pas de nouvel envoi de Stripe : à vérifier à la main
        }

        return response('ok', 200);
    }
}
