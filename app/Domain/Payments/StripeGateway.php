<?php

declare(strict_types=1);

namespace App\Domain\Payments;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;

/**
 * Stripe Checkout (cartes internationales). Session créée par l'API REST ; le paiement n'est validé
 * que par le webhook signé « checkout.session.completed ».
 */
final class StripeGateway
{
    public const TOLERANCE_SECONDS = 300;

    public function __construct(private readonly string $secret, private readonly string $webhookSecret) {}

    public static function fromConfig(): self
    {
        return new self((string) config('services.stripe.secret'), (string) config('services.stripe.webhook_secret'));
    }

    public function isConfigured(): bool
    {
        return str_starts_with($this->secret, 'sk_') && str_starts_with($this->webhookSecret, 'whsec_');
    }

    /** @return array{id:string, url:string} */
    public function createCheckout(Payment $payment, string $label, string $email, string $successUrl, string $cancelUrl, string $locale): array
    {
        $res = Http::asForm()->withToken($this->secret)->timeout(20)
            ->withHeaders(['Idempotency-Key' => $payment->order_id])
            ->post('https://api.stripe.com/v1/checkout/sessions', [
                'mode' => 'payment',
                'client_reference_id' => $payment->order_id,
                'customer_email' => $email,
                'locale' => in_array($locale, ['fr', 'en'], true) ? $locale : 'auto',
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
                'line_items[0][quantity]' => 1,
                'line_items[0][price_data][currency]' => strtolower($payment->currency),
                'line_items[0][price_data][unit_amount]' => $payment->amount_cents,
                'line_items[0][price_data][product_data][name]' => mb_substr($label, 0, 120),
                'metadata[order_id]' => $payment->order_id,
            ]);
        if (! $res->successful() || ! is_string($res->json('id')) || ! is_string($res->json('url'))) {
            throw new PaymentException('Le paiement en ligne est momentanément indisponible.');
        }

        return ['id' => (string) $res->json('id'), 'url' => (string) $res->json('url')];
    }

    /** Vérifie l'en-tête Stripe-Signature (t=…,v1=…) : HMAC-SHA256 de « t.payload ». */
    public function verifyWebhook(string $payload, string $header, ?int $now = null): bool
    {
        $parts = [];
        foreach (explode(',', $header) as $kv) {
            [$k, $v] = array_pad(explode('=', trim($kv), 2), 2, '');
            $parts[$k][] = $v;
        }
        $t = (int) ($parts['t'][0] ?? 0);
        if ($t === 0 || abs(($now ?? time()) - $t) > self::TOLERANCE_SECONDS) {
            return false;
        }
        $expected = hash_hmac('sha256', $t.'.'.$payload, $this->webhookSecret);
        foreach ($parts['v1'] ?? [] as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }
}
