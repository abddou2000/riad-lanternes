<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Actions\Experiences\BookExperience;
use App\Domain\Booking\BookingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\BookExperienceRequest;
use App\Models\Experience;
use App\Models\ExperienceBooking;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class ExperienceController extends Controller
{
    public function index(): View
    {
        return view('pages.experiences.index', ['experiences' => Experience::query()->published()->with('media')->get()]);
    }

    public function show(Experience $experience): View
    {
        abort_unless($experience->is_published, 404);
        $experience->load('media');

        return view('pages.experiences.show', ['experience' => $experience, 'idempotencyKey' => (string) Str::uuid()]);
    }

    public function book(BookExperienceRequest $request, Experience $experience, BookExperience $action): RedirectResponse
    {
        $d = $request->validated();
        try {
            $b = $action->handle(
                $experience,
                CarbonImmutable::parse($d['date']),
                (int) $d['people'],
                ['first_name' => $d['first_name'], 'last_name' => $d['last_name'], 'email' => $d['email'], 'phone' => $d['phone'], 'locale' => app()->getLocale()],
                $d['idempotency_key'],
                $d['time_slot'] ?? null,
                $d['notes'] ?? null,
            );
        } catch (BookingException $e) {
            return back()->withInput()->withErrors(['date' => $e->getMessage()]);
        }

        return redirect()->to(lroute('experience-booking.show', ['reference' => $b->reference, 't' => $b->public_token]))->with('booking_created', true);
    }

    public function booking(Request $request, string $reference): View
    {
        $b = ExperienceBooking::query()->where('reference', $reference)->with(['guest', 'experience'])->firstOrFail();
        abort_unless(is_string($t = $request->query('t')) && hash_equals($b->public_token, $t), 404);

        return view('pages.experiences.booking', ['booking' => $b]);
    }
}
