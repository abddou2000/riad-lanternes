<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Domain\Booking\BookingException;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Invoice;
use App\Support\Settings;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Émet la facture d'une réservation (une seule par réservation). Numéro F2027-0001, continu par année.
 * Rejouable sans danger : renvoie la facture existante.
 */
final class IssueInvoice
{
    public function __construct(private readonly Settings $settings) {}

    public function handle(Booking $booking, ?int $userId = null): Invoice
    {
        for ($attempt = 0; $attempt < 8; $attempt++) {
            try {
                // 3 essais internes : MariaDB peut annuler une des transactions simultanées (verrou mortel), on la rejoue
                return DB::transaction(fn () => $this->issue($booking, $userId), 3);
            } catch (UniqueConstraintViolationException $e) {
                if ($existing = Invoice::query()->where('booking_id', $booking->id)->first()) {
                    return $existing; // émise en parallèle
                }
                // numéro pris par une autre facture au même instant : on recommence
            } catch (DeadlockException) {
                // toujours en conflit : petite pause aléatoire puis nouvel essai
            } catch (QueryException $e) {
                if (! in_array($e->errorInfo[1] ?? null, [1213, 1205], true)) { // verrou mortel / attente dépassée
                    throw $e;
                }
            }
            usleep(random_int(5_000, 40_000) * ($attempt + 1));
        }

        throw new BookingException('Impossible d\'attribuer un numéro de facture, réessayez.');
    }

    private function issue(Booking $booking, ?int $userId): Invoice
    {
        /** @var Booking $b */
        $b = Booking::query()->with(['guest', 'rooms', 'extras'])->lockForUpdate()->findOrFail($booking->id);
        if ($existing = Invoice::query()->where('booking_id', $b->id)->first()) {
            return $existing;
        }
        if (! in_array($b->status, [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::Completed], true)) {
            throw new BookingException('Facture possible seulement pour une réservation confirmée, en cours ou terminée.');
        }

        $year = (int) now()->format('Y');
        // une seule ligne verrouillée par année : les émissions simultanées passent l'une après l'autre
        DB::table('invoice_counters')->insertOrIgnore(['year' => $year, 'last_sequence' => 0]);
        $last = (int) DB::table('invoice_counters')->where('year', $year)->lockForUpdate()->value('last_sequence');
        $seq = $last + 1;
        DB::table('invoice_counters')->where('year', $year)->update(['last_sequence' => $seq]);

        $lines = [];
        foreach ($b->rooms as $r) {
            // une ligne par chambre : les nuits peuvent avoir des prix différents, le total est exact
            $lines[] = ['label' => $r->room_name.' · '.$r->nights.' nuit(s) · '.$b->check_in->format('d/m/Y').' → '.$b->check_out->format('d/m/Y'),
                'quantity' => 1, 'unit_cents' => $r->subtotal_cents, 'total_cents' => $r->subtotal_cents];
        }
        foreach ($b->extras as $x) {
            $lines[] = ['label' => $x->label, 'quantity' => $x->quantity, 'unit_cents' => $x->unit_price_cents, 'total_cents' => $x->total_cents];
        }
        $s = $this->settings;

        /** @var Invoice $invoice */
        $invoice = Invoice::query()->forceCreate([
            'year' => $year, 'sequence' => $seq, 'number' => sprintf('F%d-%04d', $year, $seq),
            'booking_id' => $b->id,
            'seller' => [
                'name' => $s->string('legal_name') ?: $s->string('riad_name'), 'address' => $s->string('address'),
                'phone' => $s->string('phone'), 'email' => $s->string('email'),
                'ice' => $s->string('legal_ice'), 'if' => $s->string('legal_if'), 'rc' => $s->string('legal_rc'), 'tp' => $s->string('legal_tp'),
            ],
            'customer' => ['name' => $b->guest->full_name, 'email' => $b->guest->email, 'phone' => $b->guest->phone, 'country' => $b->guest->country, 'reference' => $b->reference],
            'lines' => $lines,
            'total_cents' => $b->total_cents,
            'vat_rate_bp' => (int) round(((float) $s->get('vat_rate', 10)) * 100),
            'currency' => $b->currency,
            'issued_at' => now(),
            'issued_by' => $userId,
        ]);

        $b->history()->create(['from_status' => $b->status, 'to_status' => $b->status, 'user_id' => $userId, 'comment' => 'Facture '.$invoice->number.' émise']);

        return $invoice;
    }
}
