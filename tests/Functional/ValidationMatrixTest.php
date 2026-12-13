<?php

namespace Tests\Functional;

use App\Models\Booking;
use App\Models\Experience;
use App\Models\ExperienceBooking;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Matrice de validation : chaque champ de chaque formulaire public, valeur par valeur.
 * Une valeur refusée = message sur ce champ précis, et rien n'est enregistré.
 */
class ValidationMatrixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->withoutMiddleware(ThrottleRequests::class);
        Notification::fake();
        $this->seed();
    }

    private function bookingPayload(array $o = []): array
    {
        return array_merge([
            'idempotency_key' => (string) Str::uuid(), 'room' => Room::query()->published()->value('slug'),
            'check_in' => today()->addDays(30)->toDateString(), 'nights' => 2, 'adults' => 2, 'children' => 0,
            'first_name' => 'Léa', 'last_name' => 'Roy', 'email' => 'lea@example.com', 'phone' => '+33 6 12 34 56 78',
            'country' => 'FR', 'arrival_time' => '17-20', 'notes' => '', 'accept' => '1', 'website' => '',
        ], $o);
    }

    public static function invalidBookingFields(): array
    {
        return [
            'clé absente' => ['idempotency_key', ''], 'clé pas uuid' => ['idempotency_key', 'abc'],
            'chambre inconnue' => ['room', 'chambre-fantome'], 'date passée' => ['check_in', '2020-01-01'],
            'date mal écrite' => ['check_in', '01/05/2027'], '0 nuit' => ['nights', 0], '31 nuits' => ['nights', 31],
            'nuits texte' => ['nights', 'deux'], '0 adulte' => ['adults', 0], '17 adultes' => ['adults', 17],
            'enfants négatifs' => ['children', -1], '11 enfants' => ['children', 11],
            'prénom vide' => ['first_name', ''], 'prénom trop long' => ['first_name', str_repeat('a', 81)],
            'nom vide' => ['last_name', ''], 'e-mail faux' => ['email', 'lea@'], 'e-mail trop long' => ['email', str_repeat('a', 180).'@example.com'],
            'téléphone lettres' => ['phone', 'appelez-moi'], 'téléphone court' => ['phone', '123'],
            'pays 3 lettres' => ['country', 'FRA'], 'heure inconnue' => ['arrival_time', '3h du matin'],
            'demande trop longue' => ['notes', str_repeat('a', 1001)], 'conditions non cochées' => ['accept', ''],
            'robot (pot de miel)' => ['website', 'http://spam'], 'options pas une liste' => ['extras', 'tout'],
            'quantité option 0' => ['extras', [1 => ['on' => '1', 'qty' => 0]], 'extras.1.qty'],
        ];
    }

    #[DataProvider('invalidBookingFields')]
    public function test_booking_form_refuses_each_invalid_value(string $field, mixed $value, ?string $errorKey = null): void
    {
        $this->post(route('booking.store'), $this->bookingPayload([$field => $value]))->assertSessionHasErrors($errorKey ?? $field);
        $this->assertSame(0, Booking::query()->count());
    }

    public function test_booking_form_accepts_the_valid_reference_payload(): void
    {
        $this->post(route('booking.store'), $this->bookingPayload())->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(1, Booking::query()->count());
    }

    private function experiencePayload(array $o = []): array
    {
        return array_merge([
            'date' => today()->addDays(5)->toDateString(), 'time_slot' => 'matin', 'people' => 2, 'first_name' => 'Ana', 'last_name' => 'Lopez',
            'email' => 'ana@example.com', 'phone' => '+212 6 00 00 00 01', 'notes' => '', 'accept' => '1', 'idempotency_key' => (string) Str::uuid(),
        ], $o);
    }

    public static function invalidExperienceFields(): array
    {
        return [
            'date aujourd\'hui' => ['date', 'today'], 'date mal écrite' => ['date', '5 mai'], 'créneau inconnu' => ['time_slot', 'nuit'],
            '0 personne' => ['people', 0], '31 personnes' => ['people', 31], 'prénom vide' => ['first_name', ''],
            'nom trop long' => ['last_name', str_repeat('b', 81)], 'e-mail faux' => ['email', 'ana.example.com'],
            'téléphone lettres' => ['phone', 'téléphone'], 'demande trop longue' => ['notes', str_repeat('a', 1001)],
            'conditions non cochées' => ['accept', ''], 'robot' => ['website', 'x'], 'clé pas uuid' => ['idempotency_key', '123'],
        ];
    }

    #[DataProvider('invalidExperienceFields')]
    public function test_experience_form_refuses_each_invalid_value(string $field, mixed $value): void
    {
        $x = Experience::query()->published()->where('is_bookable_alone', true)->firstOrFail();
        $value = $value === 'today' ? today()->toDateString() : $value;
        $this->post(route('experiences.book', $x), $this->experiencePayload([$field => $value]))->assertSessionHasErrors($field);
        $this->assertSame(0, ExperienceBooking::query()->count());
    }

    public static function invalidSearch(): array
    {
        return [
            'date passée' => ['check_in', '2020-01-01'], 'au-delà de 18 mois' => ['check_in', 'far'], '0 nuit' => ['nights', 0],
            '31 nuits' => ['nights', 31], '0 adulte' => ['adults', 0], '17 adultes' => ['adults', 17], '11 enfants' => ['children', 11],
            'nom de chambre trop long' => ['room', str_repeat('x', 81)],
        ];
    }

    #[DataProvider('invalidSearch')]
    public function test_search_refuses_each_invalid_value_without_crashing(string $field, mixed $value): void
    {
        $value = $value === 'far' ? today()->addMonths(18)->addDay()->toDateString() : $value;
        $q = ['check_in' => today()->addDays(10)->toDateString(), 'nights' => 2, 'adults' => 2, $field => $value];
        $this->get(route('booking.search', $q))->assertSessionHasErrors($field);
    }
}
