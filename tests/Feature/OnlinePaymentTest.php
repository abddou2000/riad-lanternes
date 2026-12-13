<?php

namespace Tests\Feature;

use App\Domain\Payments\CmiGateway;
use App\Domain\Payments\PaymentService;
use App\Domain\Payments\StripeGateway;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Room;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsBookings;
use Tests\TestCase;

class OnlinePaymentTest extends TestCase
{
    use BuildsBookings, RefreshDatabase;

    private function enableCmi(): CmiGateway
    {
        config(['services.cmi' => ['client_id' => '600000000', 'store_key' => 'TEST1234', 'gateway_url' => 'https://testpayment.cmi.co.ma/fim/est3Dgate']]);
        app(Settings::class)->set(['payment_provider' => 'cmi', 'deposit_percent' => 30]);

        return CmiGateway::fromConfig();
    }

    private function enableStripe(): StripeGateway
    {
        config(['services.stripe' => ['secret' => 'sk_test_x', 'webhook_secret' => 'whsec_test']]);
        app(Settings::class)->set(['payment_provider' => 'stripe', 'deposit_percent' => 50]);

        return StripeGateway::fromConfig();
    }

    private function booking()
    {
        $room = Room::factory()->withUnits(1)->create(['base_price_cents' => 133300]);

        return $this->book($room, $this->future(5), $this->future(7)); // 2 666 MAD
    }

    private function showUrl($b): string
    {
        return route('booking.show', ['reference' => $b->reference, 't' => $b->public_token]);
    }

    public function test_deposit_is_rounded_up_to_the_dirham_but_never_above_the_total(): void
    {
        $service = app(PaymentService::class);
        $b = new Booking;
        $b->total_cents = 105050; // 1 050,50 MAD
        app(Settings::class)->set(['deposit_percent' => 30]);
        $this->assertSame(31600, $service->depositCents($b)); // 315,15 → 316 MAD
        app(Settings::class)->set(['deposit_percent' => 100]);
        $this->assertSame(105050, $service->depositCents($b), 'jamais plus que le total');
        app(Settings::class)->set(['deposit_percent' => 250]);
        $this->assertSame(105050, $service->depositCents($b));
        app(Settings::class)->set(['deposit_percent' => -10]);
        $this->assertSame(0, $service->depositCents($b));
    }

    public function test_disabled_by_default_no_button_no_payment(): void
    {
        $b = $this->booking();
        $this->get($this->showUrl($b))->assertOk()->assertDontSee('et confirmer tout de suite');
        $this->get(route('booking.pay', ['reference' => $b->reference, 't' => $b->public_token]))->assertRedirect($this->showUrl($b));
        $this->assertSame(0, Payment::query()->count());

        app(Settings::class)->set(['payment_provider' => 'cmi']); // choisi mais sans clés : toujours caché
        $this->get($this->showUrl($b))->assertDontSee('et confirmer tout de suite');
    }

    public function test_cmi_hash_matches_the_ver3_algorithm(): void
    {
        $g = new CmiGateway('cid', 'KEY|1\\', 'https://x');
        $params = ['b' => 'two', 'A' => 'o|ne', 'hash' => 'ignored', 'encoding' => 'UTF-8', 'c' => ' back\\slash '];
        $plain = 'o\\|ne|two|back\\\\slash|KEY\\|1\\\\';
        $this->assertSame(base64_encode(pack('H*', hash('sha512', $plain))), $g->hash($params));
    }

    public function test_cmi_full_flow_deposit_confirms_booking_once(): void
    {
        $cmi = $this->enableCmi();
        $b = $this->booking();
        $this->get($this->showUrl($b))->assertSee('acompte (800 MAD)')->assertSee('2 nuits')->assertDontSee('2 nights');

        $page = $this->get(route('booking.pay', ['reference' => $b->reference, 't' => $b->public_token]))->assertOk()
            ->assertSee('https://testpayment.cmi.co.ma/fim/est3Dgate', false)->assertSee('name="HASH"', false);
        $p = Payment::query()->firstOrFail();
        $this->assertSame(80000, $p->amount_cents); // 30 % de 2 666 = 799,80 → 800 MAD

        $cb = ['oid' => $p->order_id, 'amount' => '800.00', 'Response' => 'Approved', 'ProcReturnCode' => '00', 'TransId' => 'T123', 'clientid' => '600000000', 'rnd' => 'abc'];
        $cb['HASH'] = $cmi->hash($cb);
        $this->post('/paiement/cmi/callback', $cb)->assertOk()->assertSee('ACTION=POSTAUTH');
        $this->post('/paiement/cmi/callback', $cb)->assertOk(); // rejoué : pas de double effet

        $this->assertSame('succeeded', $p->fresh()->status);
        $this->assertSame(BookingStatus::Confirmed, $b->fresh()->status);
        $this->assertSame(80000, $b->fresh()->paidCents());
        $this->get($this->showUrl($b))->assertSee('Acompte payé : 800 MAD.', false)->assertDontSee('et confirmer tout de suite');
    }

    public function test_cmi_forged_or_wrong_amount_callbacks_are_refused(): void
    {
        $cmi = $this->enableCmi();
        $b = $this->booking();
        $this->get(route('booking.pay', ['reference' => $b->reference, 't' => $b->public_token]));
        $p = Payment::query()->firstOrFail();

        $forged = ['oid' => $p->order_id, 'amount' => '800.00', 'Response' => 'Approved', 'ProcReturnCode' => '00', 'HASH' => 'faux'];
        $this->post('/paiement/cmi/callback', $forged)->assertSee('FAILURE');

        $cheap = ['oid' => $p->order_id, 'amount' => '1.00', 'Response' => 'Approved', 'ProcReturnCode' => '00', 'TransId' => 'T9'];
        $cheap['HASH'] = $cmi->hash($cheap);
        $this->post('/paiement/cmi/callback', $cheap)->assertSee('FAILURE');

        $this->assertSame('pending', $p->fresh()->status);
        $this->assertSame(BookingStatus::Pending, $b->fresh()->status);
    }

    public function test_cmi_declined_card_marks_failed_and_keeps_request(): void
    {
        $cmi = $this->enableCmi();
        $b = $this->booking();
        $this->get(route('booking.pay', ['reference' => $b->reference, 't' => $b->public_token]));
        $p = Payment::query()->firstOrFail();
        $cb = ['oid' => $p->order_id, 'amount' => '800.00', 'Response' => 'Declined', 'ProcReturnCode' => '51'];
        $cb['HASH'] = $cmi->hash($cb);
        $this->post('/paiement/cmi/callback', $cb)->assertOk();
        $this->assertSame('failed', $p->fresh()->status);
        $this->assertSame(BookingStatus::Pending, $b->fresh()->status);
        $this->get($this->showUrl($b))->assertSee('et confirmer tout de suite'); // peut réessayer
    }

    public function test_stripe_checkout_and_signed_webhook(): void
    {
        $stripe = $this->enableStripe();
        Http::preventStrayRequests();
        Http::fake(['api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_test_1', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_1'])]);
        $b = $this->booking();

        $this->get(route('booking.pay', ['reference' => $b->reference, 't' => $b->public_token]))->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');
        $p = Payment::query()->firstOrFail();
        $this->assertSame(133300, $p->amount_cents); // 50 %
        Http::assertSent(fn ($r) => $r['line_items[0][price_data][unit_amount]'] == 133300 && $r->hasHeader('Idempotency-Key', $p->order_id));

        $payload = json_encode(['type' => 'checkout.session.completed', 'data' => ['object' => ['id' => 'cs_test_1', 'client_reference_id' => $p->order_id, 'payment_status' => 'paid', 'amount_total' => 133300]]]);
        $t = time();
        $sig = 't='.$t.',v1='.hash_hmac('sha256', $t.'.'.$payload, 'whsec_test');

        $this->call('POST', '/paiement/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => 't='.$t.',v1=bad', 'CONTENT_TYPE' => 'application/json'], $payload)->assertStatus(400);
        $this->call('POST', '/paiement/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'], $payload)->assertOk();

        $this->assertSame('succeeded', $p->fresh()->status);
        $this->assertSame(BookingStatus::Confirmed, $b->fresh()->status);
    }

    public function test_stripe_old_signature_is_rejected(): void
    {
        $s = new StripeGateway('sk_x', 'whsec_test');
        $t = time() - 3600;
        $this->assertFalse($s->verifyWebhook('{}', 't='.$t.',v1='.hash_hmac('sha256', $t.'.{}', 'whsec_test')));
    }
}
