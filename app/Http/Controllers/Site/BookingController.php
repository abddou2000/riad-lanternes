<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Actions\Booking\CreateBooking;
use App\Domain\Availability\AvailabilityService;
use App\Domain\Availability\StayPeriod;
use App\Domain\Booking\BookingException;
use App\Domain\Booking\BookingRequest;
use App\Domain\Pricing\PriceCalculator;
use App\Http\Controllers\Controller;
use App\Http\Requests\SearchAvailabilityRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Experience;
use App\Models\Room;
use App\Notifications\BookingReceived;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Tunnel : dates → chambres libres → coordonnées → confirmation.
 * Aucun prix n'est calculé côté navigateur.
 */
final class BookingController extends Controller
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly PriceCalculator $pricing,
    ) {}

    public function search(SearchAvailabilityRequest $request): View
    {
        $period = $request->period();
        $results = collect();
        if ($period !== null) {
            $rooms = $this->availability->availableRooms($period, $request->adults(), $request->children())->load(['media', 'activeUnits']);
            // 2 requêtes pour toutes les chambres (au lieu de 2 par chambre)
            $quotes = $this->pricing->quoteMany($rooms, $period);
            $left = $this->availability->freeUnitCounts($rooms->modelKeys(), $period);
            $results = $rooms->map(fn (Room $room) => [
                'room' => $room,
                'quote' => $quotes[$room->id],
                'left' => $left[$room->id] ?? 0,
            ]);
            $wanted = $request->validated('room');
            if ($wanted) {
                $results = $results->sortBy(fn (array $r) => $r['room']->slug === $wanted ? 0 : 1)->values();
            }
        }

        return view('pages.booking.search', [
            'period' => $period,
            'results' => $results,
            'input' => $request->validated(),
            'query' => array_filter($request->only(['check_in', 'nights', 'adults', 'children']), fn ($v) => $v !== null && $v !== ''),
        ]);
    }

    public function details(SearchAvailabilityRequest $request): View|RedirectResponse
    {
        $period = $request->period();
        $room = Room::query()->published()->where('slug', (string) $request->validated('room'))->first();
        if ($period === null || $room === null) {
            return redirect()->to(lroute('booking.search', $request->query()));
        }
        if (! $this->availability->isAvailable($room, $period)) {
            return redirect()->to(lroute('booking.search', $request->query()))
                ->with('booking_error', BookingException::unavailable($room->name)->getMessage());
        }
        $room->load('media');

        return view('pages.booking.details', [
            'room' => $room,
            'period' => $period,
            'quote' => $this->pricing->quote($room, $period),
            'adults' => $request->adults(),
            'children' => $request->children(),
            'extras' => Experience::query()->published()->where('is_bookable_as_extra', true)->get(),
            'idempotencyKey' => (string) Str::uuid(),
            'query' => array_filter($request->only(['check_in', 'nights', 'adults', 'children', 'room'])),
        ]);
    }

    public function store(StoreBookingRequest $request, CreateBooking $create): RedirectResponse
    {
        $data = $request->validated();
        $room = Room::query()->where('slug', $data['room'])->firstOrFail();
        $period = StayPeriod::fromNights($data['check_in'], (int) $data['nights']);

        try {
            $booking = $create->handle(new BookingRequest(
                period: $period,
                adults: (int) $data['adults'],
                children: (int) $data['children'],
                roomIds: [$room->id],
                guest: [
                    'first_name' => $data['first_name'], 'last_name' => $data['last_name'], 'email' => $data['email'],
                    'phone' => $data['phone'], 'country' => $data['country'] ?? null, 'locale' => app()->getLocale(),
                ],
                extras: $request->extras(),
                idempotencyKey: $data['idempotency_key'],
                notesGuest: $data['notes'] ?? null,
                arrivalTime: $data['arrival_time'] ?? null,
            ));
        } catch (BookingException $e) {
            return redirect()->to(lroute('booking.search', [
                'check_in' => $data['check_in'], 'nights' => $data['nights'], 'adults' => $data['adults'], 'children' => $data['children'],
            ]))->with('booking_error', $e->getMessage().' '.__('Voici les chambres encore libres.'));
        }

        if ($booking->wasRecentlyCreated) {
            BookingReceived::dispatchFor($booking);
        }

        return redirect()->to(lroute('booking.show', ['reference' => $booking->reference, 't' => $booking->public_token]))
            ->with('booking_created', true);
    }

    public function show(Request $request, string $reference): View
    {
        $booking = Booking::query()->where('reference', $reference)->with(['guest', 'rooms', 'extras'])->firstOrFail();
        abort_unless(is_string($t = $request->query('t')) && hash_equals($booking->public_token, $t), 404);

        return view('pages.booking.show', ['booking' => $booking]);
    }
}
