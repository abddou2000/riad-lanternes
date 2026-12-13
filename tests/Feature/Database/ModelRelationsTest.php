<?php

namespace Tests\Feature\Database;

use App\Actions\Billing\IssueInvoice;
use App\Actions\Experiences\BookExperience;
use App\Actions\Rooms\BlockRoomUnit;
use App\Domain\Availability\StayPeriod;
use App\Enums\BookingStatus;
use App\Models\Experience;
use App\Models\IcalFeed;
use App\Models\Room;
use App\Models\RoomUnit;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use ReflectionMethod;
use ReflectionNamedType;
use Tests\Support\BuildsBookings;
use Tests\TestCase;

/**
 * Chaque relation de chaque modèle : la requête fonctionne, pointe vers le bon modèle,
 * et chaque clé étrangère remplie retrouve bien sa ligne (aucun lien orphelin).
 */
class ModelRelationsTest extends TestCase
{
    use BuildsBookings, RefreshDatabase;

    public function test_every_relation_of_every_model_resolves(): void
    {
        Notification::fake();
        $this->seed();
        // un jeu de données qui remplit toutes les tables
        $room = Room::query()->orderBy('id')->firstOrFail();
        $extra = Experience::query()->where('is_bookable_as_extra', true)->firstOrFail();
        $b = $this->book($room, $this->future(10), $this->future(12), ['status' => BookingStatus::Confirmed, 'extras' => [['experience_id' => $extra->id, 'quantity' => 1]]]);
        app(IssueInvoice::class)->handle($b);
        $b->payments()->forceCreate(['booking_id' => $b->id, 'provider' => 'cmi', 'order_id' => $b->reference.'-A', 'amount_cents' => 1000, 'currency' => 'MAD', 'status' => 'pending']);
        $unit = RoomUnit::query()->whereKeyNot($b->rooms()->value('room_unit_id'))->firstOrFail();
        $feed = IcalFeed::query()->create(['room_unit_id' => $unit->id, 'name' => 'Airbnb', 'url' => 'https://www.airbnb.com/x.ics', 'is_active' => true]);
        app(BlockRoomUnit::class)->handle($unit, new StayPeriod($this->future(20), $this->future(22)), 'Airbnb', null, $feed->id, 'uid-1');
        app(BookExperience::class)->handle(Experience::query()->where('is_bookable_alone', true)->firstOrFail(), CarbonImmutable::today()->addDays(5), 1,
            ['first_name' => 'Ana', 'last_name' => 'Lopez', 'email' => 'ana@example.com', 'phone' => '+212600000001'], (string) Str::uuid());
        app(Settings::class)->set(['riad_name' => 'Riad Test']);
        $room->rates()->create(['label' => 'Été', 'starts_on' => '2027-07-01', 'ends_on' => '2027-08-01', 'price_cents' => 100000, 'min_nights' => 1]);

        $checked = 0;
        foreach (glob(app_path('Models/*.php')) as $file) {
            $class = 'App\\Models\\'.basename($file, '.php');
            $row = $class::query()->first();
            $this->assertNotNull($row, "aucune ligne pour $class : compléter le jeu de données");

            foreach ((new \ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $m) {
                $type = $m->getReturnType();
                if ($m->class !== $class || $m->getNumberOfParameters() > 0 || ! $type instanceof ReflectionNamedType || ! is_subclass_of($type->getName(), Relation::class)) {
                    continue;
                }
                /** @var Relation $rel */
                $rel = $row->{$m->name}();
                $this->assertInstanceOf(Model::class, $rel->getRelated(), "$class::{$m->name}");
                $rel->get(); // la requête est valide
                if ($rel instanceof BelongsTo && $row->{$rel->getForeignKeyName()} !== null) {
                    $this->assertNotNull($row->{$m->name}()->withoutGlobalScopes()->first(), "$class::{$m->name} : clé étrangère orpheline");
                }
                $checked++;
            }
        }
        $this->assertGreaterThan(30, $checked);
    }
}
