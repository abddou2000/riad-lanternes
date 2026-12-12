<?php

declare(strict_types=1);

namespace App\Exports;

use App\Models\Booking;
use App\Models\Guest;
use App\Support\CsvExport;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class AdminExports
{
    public static function bookings(): StreamedResponse
    {
        $money = fn (int $cents) => number_format($cents / 100, 2, ',', '');

        return CsvExport::download('reservations-'.now()->format('Y-m-d').'.csv',
            Booking::query()->with(['guest', 'rooms.unit'])->orderBy('id'), [
                'Référence' => fn (Booking $b) => $b->reference,
                'Statut' => fn (Booking $b) => $b->status->label(),
                'Arrivée' => fn (Booking $b) => $b->check_in->format('d/m/Y'),
                'Départ' => fn (Booking $b) => $b->check_out->format('d/m/Y'),
                'Nuits' => fn (Booking $b) => $b->period()->nightsCount(),
                'Chambres' => fn (Booking $b) => $b->rooms->map(fn ($r) => $r->room_name.' ('.$r->unit->code.')')->implode(', '),
                'Adultes' => fn (Booking $b) => $b->adults,
                'Enfants' => fn (Booking $b) => $b->children,
                'Client' => fn (Booking $b) => $b->guest->full_name,
                'E-mail' => fn (Booking $b) => $b->guest->email,
                'Téléphone' => fn (Booking $b) => $b->guest->phone,
                'Pays' => fn (Booking $b) => $b->guest->country,
                'Source' => fn (Booking $b) => $b->source->label(),
                'Chambres (MAD)' => fn (Booking $b) => $money($b->rooms_total_cents),
                'Extras (MAD)' => fn (Booking $b) => $money($b->extras_total_cents),
                'Total (MAD)' => fn (Booking $b) => $money($b->total_cents),
                'Créée le' => fn (Booking $b) => $b->created_at->format('d/m/Y H:i'),
            ]);
    }

    public static function guests(): StreamedResponse
    {
        return CsvExport::download('clients-'.now()->format('Y-m-d').'.csv',
            Guest::query()->withCount('bookings')->orderBy('id'), [
                'Prénom' => fn (Guest $g) => $g->first_name,
                'Nom' => fn (Guest $g) => $g->last_name,
                'E-mail' => fn (Guest $g) => $g->email,
                'Téléphone' => fn (Guest $g) => $g->phone,
                'Pays' => fn (Guest $g) => $g->country,
                'Langue' => fn (Guest $g) => $g->locale,
                'Réservations' => fn (Guest $g) => $g->bookings_count,
                'Notes' => fn (Guest $g) => $g->notes,
            ]);
    }
}
