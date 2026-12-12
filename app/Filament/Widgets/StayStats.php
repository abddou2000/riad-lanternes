<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Enums\UnitStatus;
use App\Models\Booking;
use App\Models\RoomNight;
use App\Models\RoomUnit;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StayStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    // affiché directement avec la page : évite un aller-retour serveur par widget
    protected static ?bool $isLazyLoaded = false;

    protected function getStats(): array
    {
        $today = today()->toDateString();
        $active = [BookingStatus::Pending->value, BookingStatus::Confirmed->value, BookingStatus::CheckedIn->value];

        $arrivals = Booking::query()->whereIn('status', $active)->whereDate('check_in', $today)->count();
        $departures = Booking::query()->whereIn('status', [BookingStatus::CheckedIn->value, BookingStatus::Confirmed->value])->whereDate('check_out', $today)->count();
        $pending = Booking::query()->where('status', BookingStatus::Pending->value)->count();

        $start = today()->startOfMonth();
        $end = today()->endOfMonth();
        $units = RoomUnit::query()->where('status', UnitStatus::Active->value)->count();
        $capacity = max(1, $units * (int) $start->daysInMonth);
        $sold = RoomNight::query()->whereNotNull('booking_room_id')->whereBetween('night', [$start->toDateString(), $end->toDateString()])->count();

        return [
            Stat::make('Arrivées aujourd\'hui', (string) $arrivals)->icon('heroicon-o-arrow-right-end-on-rectangle'),
            Stat::make('Départs aujourd\'hui', (string) $departures)->icon('heroicon-o-arrow-left-start-on-rectangle'),
            Stat::make('Demandes à confirmer', (string) $pending)->color($pending > 0 ? 'warning' : 'gray')->icon('heroicon-o-bell-alert'),
            Stat::make('Occupation du mois', round($sold * 100 / $capacity).' %')->description($sold.' nuits vendues sur '.$capacity)->icon('heroicon-o-chart-bar'),
        ];
    }
}
