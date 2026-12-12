<?php

namespace Tests\Feature;

use App\Actions\Billing\IssueInvoice;
use App\Actions\Booking\TransitionBooking;
use App\Domain\Booking\BookingException;
use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Models\Invoice;
use App\Models\Room;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\BuildsBookings;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use BuildsBookings, RefreshDatabase;

    private function confirmed(Room $room, int $from, int $to)
    {
        $b = $this->book($room, $this->future($from), $this->future($to));
        app(TransitionBooking::class)->handle($b, BookingStatus::Confirmed);

        return $b->fresh();
    }

    public function test_numbers_are_continuous_and_one_invoice_per_booking(): void
    {
        $room = Room::factory()->withUnits(3)->create(['base_price_cents' => 110000]);
        $a = $this->confirmed($room, 3, 5);
        $b = $this->confirmed($room, 3, 4);

        $i1 = app(IssueInvoice::class)->handle($a);
        $i2 = app(IssueInvoice::class)->handle($b);
        $again = app(IssueInvoice::class)->handle($a);

        $y = now()->format('Y');
        $this->assertSame(["F{$y}-0001", "F{$y}-0002"], [$i1->number, $i2->number]);
        $this->assertSame($i1->id, $again->id);
        $this->assertSame(2, Invoice::query()->count());
    }

    public function test_pending_or_cancelled_booking_cannot_be_invoiced(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $b = $this->book($room, $this->future(3), $this->future(5));
        $this->expectException(BookingException::class);
        app(IssueInvoice::class)->handle($b);
    }

    public function test_amounts_are_snapshotted_and_vat_split_is_exact(): void
    {
        app(Settings::class)->set(['vat_rate' => 10, 'legal_ice' => '001234567000089']);
        $room = Room::factory()->withUnits(1)->create(['base_price_cents' => 133333]);
        $b = $this->confirmed($room, 3, 6);
        $inv = app(IssueInvoice::class)->handle($b);

        $this->assertSame($b->total_cents, $inv->total_cents);
        $this->assertSame($inv->total_cents, $inv->net()->cents + $inv->vat()->cents);
        $this->assertSame((int) round($b->total_cents / 1.1), $inv->net()->cents);
        $this->assertSame(array_sum(array_column($inv->lines, 'total_cents')), $inv->total_cents);
        $this->assertSame('001234567000089', $inv->seller['ice']);

        $room->update(['base_price_cents' => 999900]);
        app(Settings::class)->set(['legal_ice' => 'AUTRE']);
        $this->assertSame('001234567000089', $inv->fresh()->seller['ice']); // figé
    }

    public function test_invoice_page_requires_login_and_shows_totals(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $inv = app(IssueInvoice::class)->handle($this->confirmed($room, 3, 5));

        $this->get(route('invoice.print', $inv))->assertRedirect(route('filament.admin.auth.login'));
        $this->actingAs(User::factory()->create(['is_active' => false]))->get(route('invoice.print', $inv))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('invoice.print', $inv))->assertOk()
            ->assertSee($inv->number)->assertSee('Total TTC')->assertSee('TVA 10 %')->assertSee('Identifiants légaux à compléter');
    }

    public function test_admin_issues_invoice_from_booking_page(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $room = Room::factory()->withUnits(1)->create();
        $b = $this->confirmed($room, 3, 5);

        Livewire::test(ViewBooking::class, ['record' => $b->getRouteKey()])
            ->assertActionVisible('invoiceIssue')->assertActionHidden('invoiceShow')
            ->callAction('invoiceIssue')
            ->assertActionVisible('invoiceShow')->assertActionHidden('invoiceIssue');
        $this->assertNotNull($b->fresh()->invoice);
    }

    public function test_guest_printable_confirmation_in_both_languages(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $b = $this->book($room, $this->future(3), $this->future(5));
        $this->get(route('booking.print', ['reference' => $b->reference, 't' => $b->public_token]))->assertOk()->assertSee('Demande de réservation')->assertSee($b->reference);
        $this->get(route('en.booking.print', ['reference' => $b->reference, 't' => $b->public_token]))->assertOk()->assertSee('Booking request');
        $this->get(route('booking.print', ['reference' => $b->reference, 't' => 'faux']))->assertNotFound();
    }
}
