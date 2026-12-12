<?php

namespace Tests\Feature;

use App\Actions\Experiences\BookExperience;
use App\Actions\Experiences\SetExperienceBookingStatus;
use App\Domain\Booking\BookingException;
use App\Filament\Resources\ExperienceBookings\Pages\ListExperienceBookings;
use App\Models\Experience;
use App\Models\ExperienceBooking;
use App\Models\User;
use App\Notifications\ExperienceBookingNotice;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ExperienceBookingTest extends TestCase
{
    use RefreshDatabase;

    private function exp(array $a = []): Experience
    {
        return Experience::factory()->create(array_merge(['slug' => 'hammam', 'title' => 'Hammam privé', 'price_cents' => 45000, 'price_unit' => 'per_person',
            'max_people' => 4, 'is_bookable_alone' => true, 'is_published' => true, 'translations' => ['en' => ['title' => 'Private hammam']]], $a));
    }

    private array $guest = ['first_name' => 'Ana', 'last_name' => 'Lopez', 'email' => 'ana@example.com', 'phone' => '+34 600 000 000'];

    private function form(array $over = []): array
    {
        return array_merge($this->guest, ['date' => today()->addDays(5)->toDateString(), 'people' => 2, 'accept' => '1', 'idempotency_key' => (string) Str::uuid()], $over);
    }

    public function test_guest_books_an_experience_alone_from_the_page(): void
    {
        Notification::fake();
        $x = $this->exp();
        $this->get('/experiences/hammam')->assertOk()->assertSee('Envoyer ma demande');

        $res = $this->post('/experiences/hammam', $this->form());
        $b = ExperienceBooking::query()->firstOrFail();
        $res->assertRedirect(route('experience-booking.show', ['reference' => $b->reference, 't' => $b->public_token]));
        $this->assertSame(90000, $b->total_cents); // 2 × 450
        $this->assertSame('pending', $b->status);
        $this->get((string) $res->headers->get('Location'))->assertOk()->assertSee('Demande bien reçue.')->assertSee('Hammam privé');
        Notification::assertSentToTimes(new AnonymousNotifiable, ExperienceBookingNotice::class, 2); // client + réception
    }

    public function test_english_flow_and_mail_language(): void
    {
        Notification::fake();
        $this->exp();
        $this->get('/en/experiences/hammam')->assertOk()->assertSee('Send my request')->assertSee('Private hammam');
        $res = $this->post('/en/experiences/hammam', $this->form());
        $this->assertStringContainsString('/en/experience-booking/', (string) $res->headers->get('Location'));
        $this->assertSame('en', ExperienceBooking::query()->firstOrFail()->guest->locale);
        Notification::assertSentTo(new AnonymousNotifiable, ExperienceBookingNotice::class, fn ($n) => $n->kind === 'received' && $n->locale === 'en');
    }

    public function test_flat_price_per_group(): void
    {
        $x = $this->exp(['price_unit' => 'per_vehicle', 'price_cents' => 150000]);
        $b = app(BookExperience::class)->handle($x, CarbonImmutable::today()->addDays(3), 4, $this->guest, (string) Str::uuid());
        $this->assertSame(150000, $b->total_cents);
    }

    public function test_rules_not_alone_past_date_too_many_people(): void
    {
        $ok = $this->exp();
        $not = $this->exp(['slug' => 'diner', 'is_bookable_alone' => false]);
        foreach ([[$not, 3, 2], [$ok, 0, 2], [$ok, 3, 5], [$ok, 400, 2]] as [$x, $days, $people]) {
            try {
                app(BookExperience::class)->handle($x, CarbonImmutable::today()->addDays($days), $people, $this->guest, (string) Str::uuid());
                $this->fail('accepted');
            } catch (BookingException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->post('/experiences/diner', $this->form())->assertSessionHasErrors('date');
        $this->assertSame(0, ExperienceBooking::query()->count());
    }

    public function test_daily_capacity_counts_active_bookings_only(): void
    {
        $x = $this->exp(['daily_capacity' => 4]);
        $day = CarbonImmutable::today()->addDays(7);
        $a = app(BookExperience::class)->handle($x, $day, 3, $this->guest, (string) Str::uuid());
        try {
            app(BookExperience::class)->handle($x, $day, 2, $this->guest, (string) Str::uuid());
            $this->fail('over capacity');
        } catch (BookingException $e) {
            $this->assertStringContainsString('1', $e->getMessage());
        }
        app(SetExperienceBookingStatus::class)->handle($a, 'cancelled');
        app(BookExperience::class)->handle($x, $day, 4, $this->guest, (string) Str::uuid());
        app(BookExperience::class)->handle($x, $day->addDay(), 4, $this->guest, (string) Str::uuid()); // autre jour
        $this->assertSame(3, ExperienceBooking::query()->count());
    }

    public function test_double_submit_is_idempotent_and_honeypot_blocks_bots(): void
    {
        $this->exp();
        $form = $this->form();
        $this->post('/experiences/hammam', $form);
        $this->post('/experiences/hammam', $form);
        $this->assertSame(1, ExperienceBooking::query()->count());
        $this->post('/experiences/hammam', $this->form(['website' => 'http://spam']))->assertSessionHasErrors('website');
        $this->assertSame(1, ExperienceBooking::query()->count());
    }

    public function test_reception_confirms_and_guest_is_notified_status_machine(): void
    {
        Notification::fake();
        $this->actingAs(User::factory()->create());
        $x = $this->exp();
        $b = app(BookExperience::class)->handle($x, CarbonImmutable::today()->addDays(3), 2, $this->guest, (string) Str::uuid());
        $this->get('/admin/experience-bookings')->assertOk()->assertSee($b->reference);

        Livewire::test(ListExperienceBookings::class)
            ->callTableAction('to_confirmed', $b);
        $this->assertSame('confirmed', $b->fresh()->status);
        Notification::assertSentTo(new AnonymousNotifiable, ExperienceBookingNotice::class, fn ($n) => $n->kind === 'confirmed');

        $this->expectException(BookingException::class);
        app(SetExperienceBookingStatus::class)->handle($b->fresh(), 'pending');
    }

    public function test_wrong_token_hides_booking(): void
    {
        $b = app(BookExperience::class)->handle($this->exp(), CarbonImmutable::today()->addDays(3), 2, $this->guest, (string) Str::uuid());
        $this->get(route('experience-booking.show', ['reference' => $b->reference, 't' => 'x']))->assertNotFound();
    }
}
