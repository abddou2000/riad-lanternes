<?php

namespace Tests\Support;

use App\Enums\BookingStatus;
use Illuminate\Support\Facades\DB;

/**
 * Règles qui doivent TOUJOURS être vraies dans la base, quelle que soit la suite d'opérations.
 * Une seule violation = un bug de synchronisation entre tables.
 */
trait AssertsInvariants
{
    protected function assertInvariants(string $context = ''): void
    {
        $ctx = $context !== '' ? " [{$context}]" : '';
        $holding = array_map(fn (BookingStatus $s) => $s->value, array_filter(BookingStatus::cases(), fn (BookingStatus $s) => $s->holdsNights()));
        $in = "'".implode("','", $holding)."'";

        // 1. Une nuit appartient à exactement un propriétaire (réservation OU blocage) — doublé par le CHECK SQL.
        $this->assertSame(0, DB::table('room_nights')->whereRaw('(booking_room_id IS NULL) = (room_block_id IS NULL)')->count(), 'nuit sans propriétaire unique'.$ctx);

        // 2. Les réservations qui ne retiennent pas de nuits n'en ont aucune.
        $orphans = DB::table('room_nights as n')->join('booking_rooms as br', 'br.id', '=', 'n.booking_room_id')
            ->join('bookings as b', 'b.id', '=', 'br.booking_id')->whereRaw("b.status NOT IN ({$in})")->count();
        $this->assertSame(0, $orphans, 'nuits retenues par une réservation annulée/expirée'.$ctx);

        // 3. Chaque ligne d'une réservation active a exactement ses nuits, sur son unité, dans [arrivée, départ).
        $lines = DB::table('booking_rooms as br')->join('bookings as b', 'b.id', '=', 'br.booking_id')
            ->whereRaw("b.status IN ({$in})")->get(['br.id', 'br.room_unit_id', 'br.nights', 'b.check_in', 'b.check_out', 'b.reference']);
        foreach ($lines as $l) {
            $nights = DB::table('room_nights')->where('booking_room_id', $l->id)->orderBy('night')->get(['night', 'room_unit_id']);
            $expected = (int) round((strtotime($l->check_out) - strtotime($l->check_in)) / 86400);
            $this->assertSame($expected, $nights->count(), "nombre de nuits {$l->reference}".$ctx);
            $this->assertSame($expected, (int) $l->nights, "nights figé {$l->reference}".$ctx);
            foreach ($nights as $i => $n) {
                $this->assertSame((int) $l->room_unit_id, (int) $n->room_unit_id, "unité {$l->reference}".$ctx);
                $this->assertSame(date('Y-m-d', strtotime($l->check_in." +{$i} day")), substr((string) $n->night, 0, 10), "date {$l->reference}".$ctx);
            }
        }

        // 4. Totaux cohérents (CHECK SQL + somme des lignes).
        $bad = DB::table('bookings as b')
            ->whereRaw('b.rooms_total_cents <> (SELECT COALESCE(SUM(subtotal_cents),0) FROM booking_rooms WHERE booking_id = b.id)')
            ->orWhereRaw('b.extras_total_cents <> (SELECT COALESCE(SUM(total_cents),0) FROM booking_extras WHERE booking_id = b.id)')
            ->orWhereRaw('b.total_cents <> b.rooms_total_cents + b.extras_total_cents')->count();
        $this->assertSame(0, $bad, 'totaux incohérents'.$ctx);

        // 5. Un blocage couvre exactement ses nuits.
        foreach (DB::table('room_blocks')->get() as $blk) {
            $expected = (int) round((strtotime($blk->ends_on) - strtotime($blk->starts_on)) / 86400);
            $this->assertSame($expected, DB::table('room_nights')->where('room_block_id', $blk->id)->count(), "blocage {$blk->id}".$ctx);
        }

        // 6. Numéros de facture continus par année.
        foreach (DB::table('invoices')->select('year')->distinct()->pluck('year') as $y) {
            $seq = DB::table('invoices')->where('year', $y)->orderBy('sequence')->pluck('sequence')->map(fn ($v) => (int) $v)->all();
            $this->assertSame(range(1, count($seq)), $seq, "factures {$y}".$ctx);
            $this->assertSame(count($seq), (int) DB::table('invoice_counters')->where('year', $y)->value('last_sequence'), "compteur de factures {$y}".$ctx);
        }

        // 7. On n'encaisse jamais plus que le total.
        $over = DB::table('bookings as b')->whereRaw("(SELECT COALESCE(SUM(amount_cents),0) FROM payments WHERE booking_id = b.id AND status = 'succeeded') > b.total_cents")->count();
        $this->assertSame(0, $over, 'paiements > total'.$ctx);

        // 8. Historique : chaque réservation a au moins sa ligne de création.
        $noHistory = DB::table('bookings as b')->whereNotExists(fn ($q) => $q->from('booking_status_history')->whereColumn('booking_id', 'b.id'))->count();
        $this->assertSame(0, $noHistory, 'réservation sans historique'.$ctx);
    }
}
