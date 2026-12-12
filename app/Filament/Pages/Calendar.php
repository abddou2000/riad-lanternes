<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\RoomNight;
use App\Models\RoomUnit;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/**
 * Planning : unités × jours. Lecture seule de room_nights (la source de vérité de l'occupation).
 */
class Calendar extends Page
{
    public const DAYS = 21;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Planning';

    protected static ?string $title = 'Planning des chambres';

    protected static string|\UnitEnum|null $navigationGroup = 'Réservations';

    protected static ?int $navigationSort = 0;

    protected static ?string $slug = 'planning';

    protected string $view = 'filament.pages.calendar';

    #[Url(as: 'du')]
    public string $start = '';

    public function mount(): void
    {
        $this->start = $this->normalize($this->start);
    }

    public function shift(int $days): void
    {
        $this->start = $this->from()->addDays($days)->toDateString();
    }

    public function today(): void
    {
        $this->start = $this->normalize('');
    }

    public function updatedStart(): void
    {
        $this->start = $this->normalize($this->start);
    }

    public function from(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->start)->startOfDay();
    }

    /** @return list<CarbonImmutable> */
    public function days(): array
    {
        $from = $this->from();

        return array_map(fn (int $i) => $from->addDays($i), range(0, self::DAYS - 1));
    }

    /**
     * @return array{units: Collection<int, RoomUnit>, cells: array<int, array<string, array{type:string,label:string,url:?string,color:string,title:string}>>}
     */
    public function grid(): array
    {
        $from = $this->from();
        $to = $from->addDays(self::DAYS - 1);

        $units = RoomUnit::query()
            ->with(['room' => fn ($query) => $query->withTrashed()])
            ->where(fn ($query) => $query->where('status', '!=', 'retired')
                ->orWhereHas('nights', fn ($q2) => $q2->whereBetween('night', [$from->toDateString(), $to->toDateString()])))
            ->get()
            ->sortBy(fn (RoomUnit $u) => [$u->room?->position ?? 0, $u->room?->name ?? '', $u->code])
            ->values();

        $nights = RoomNight::query()
            ->with(['bookingRoom.booking.guest', 'block.feed'])
            ->whereBetween('night', [$from->toDateString(), $to->toDateString()])
            ->get();

        $cells = [];
        $urls = []; // une URL par réservation (pas une par nuit)
        foreach ($nights as $night) {
            $day = $night->night->toDateString();
            if ($night->bookingRoom !== null) {
                $booking = $night->bookingRoom->booking;
                $status = $booking->status;
                $cells[$night->room_unit_id][$day] = [
                    'type' => 'booking',
                    'label' => $booking->guest->last_name,
                    'url' => $urls[$booking->id] ??= BookingResource::getUrl('view', ['record' => $booking]),
                    'color' => match ($status) {
                        BookingStatus::Pending => '#f59e0b',
                        BookingStatus::Confirmed => '#16a34a',
                        BookingStatus::CheckedIn => '#2563eb',
                        default => '#6b7280',
                    },
                    'title' => "{$booking->reference} · {$booking->guest->full_name} · {$status->label()}",
                ];
            } else {
                $cells[$night->room_unit_id][$day] = [
                    'type' => 'block',
                    'label' => $night->block?->feed !== null ? $night->block->feed->name : 'Fermé',
                    'url' => null,
                    'color' => $night->block?->feed !== null ? '#7c3aed' : '#9f1239',
                    'title' => 'Blocage : '.($night->block?->reason ?? ''),
                ];
            }
        }

        return ['units' => $units, 'cells' => $cells];
    }

    private function normalize(string $value): string
    {
        try {
            $date = $value === '' ? CarbonImmutable::today() : CarbonImmutable::parse($value);
        } catch (\Throwable) {
            $date = CarbonImmutable::today();
        }

        return $date->startOfDay()->toDateString();
    }
}
