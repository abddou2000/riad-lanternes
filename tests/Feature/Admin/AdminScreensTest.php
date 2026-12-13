<?php

namespace Tests\Feature\Admin;

use App\Actions\Booking\TransitionBooking;
use App\Actions\Experiences\BookExperience;
use App\Actions\Rooms\BlockRoomUnit;
use App\Domain\Availability\StayPeriod;
use App\Enums\BookingStatus;
use App\Enums\UnitStatus;
use App\Filament\Pages\Calendar;
use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Resources\ExperienceBookings\ExperienceBookingResource;
use App\Filament\Resources\ExperienceBookings\Pages\ListExperienceBookings;
use App\Filament\Resources\Experiences\Pages\CreateExperience;
use App\Filament\Resources\Experiences\Pages\EditExperience;
use App\Filament\Resources\Guests\Pages\EditGuest;
use App\Filament\Resources\IcalFeeds\Pages\CreateIcalFeed;
use App\Filament\Resources\IcalFeeds\Pages\ListIcalFeeds;
use App\Filament\Resources\Places\Pages\EditPlace;
use App\Filament\Resources\Reviews\Pages\EditReview;
use App\Filament\Resources\RoomBlocks\Pages\CreateRoomBlock;
use App\Filament\Resources\RoomBlocks\Pages\ListRoomBlocks;
use App\Filament\Resources\RoomBlocks\RoomBlockResource;
use App\Filament\Resources\Rooms\Pages\CreateRoom;
use App\Filament\Resources\Rooms\Pages\EditRoom;
use App\Filament\Resources\Rooms\Pages\ListRooms;
use App\Filament\Resources\Rooms\RelationManagers\PhotosRelationManager;
use App\Filament\Resources\Rooms\RelationManagers\RatesRelationManager;
use App\Filament\Resources\Rooms\RelationManagers\UnitsRelationManager;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Support\PhotoUploads;
use App\Models\ActivityLog;
use App\Models\Experience;
use App\Models\IcalFeed;
use App\Models\Payment;
use App\Models\Place;
use App\Models\Review;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Models\RoomNight;
use App\Models\RoomRate;
use App\Models\RoomUnit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification as Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Support\AssertsInvariants;
use Tests\Support\BuildsBookings;
use Tests\TestCase;

/**
 * Chaque écran de l'admin : formulaires (valeurs valides et invalides), actions de tableau
 * et cas d'échec (message clair, aucune donnée abîmée).
 */
class AdminScreensTest extends TestCase
{
    use AssertsInvariants, BuildsBookings, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
        $this->seed();
        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    private function room(): Room
    {
        return Room::query()->orderBy('id')->firstOrFail();
    }

    private function relation(string $class, ?Room $room = null)
    {
        return Livewire::test($class, ['ownerRecord' => $room ?? $this->room(), 'pageClass' => EditRoom::class]);
    }

    // ---------- Chambres : tarifs saisonniers ----------

    public function test_seasonal_rates_create_edit_delete_and_overlap_is_refused(): void
    {
        $room = $this->room();
        $rm = $this->relation(RatesRelationManager::class, $room);
        $rm->assertCanSeeTableRecords($room->rates)
            ->callTableAction('create', data: ['label' => 'Haute', 'starts_on' => '2027-07-01', 'ends_on' => '2027-09-01', 'price_cents' => '1500', 'min_nights' => 2])
            ->assertHasNoTableActionErrors();
        $rate = RoomRate::query()->where('label', 'Haute')->firstOrFail();
        $this->assertSame(150000, $rate->price_cents);

        // chevauchement avec la période créée → refusé
        $this->relation(RatesRelationManager::class, $room)
            ->callTableAction('create', data: ['label' => 'Août', 'starts_on' => '2027-08-01', 'ends_on' => '2027-08-15', 'price_cents' => '1800', 'min_nights' => 1])
            ->assertHasTableActionErrors(['ends_on']);
        $this->assertSame(0, RoomRate::query()->where('label', 'Août')->count());

        // fin avant début, nuits minimum hors limites → refusé
        $this->relation(RatesRelationManager::class, $room)
            ->callTableAction('create', data: ['label' => 'X', 'starts_on' => '2028-02-10', 'ends_on' => '2028-02-01', 'price_cents' => '100', 'min_nights' => 40])
            ->assertHasTableActionErrors(['ends_on', 'min_nights']);

        // modifier sa propre période ne compte pas comme un chevauchement
        $this->relation(RatesRelationManager::class, $room)
            ->callTableAction('edit', $rate, data: ['label' => 'Haute saison', 'starts_on' => '2027-07-01', 'ends_on' => '2027-09-15', 'price_cents' => '1600', 'min_nights' => 3])
            ->assertHasNoTableActionErrors();
        $this->assertSame(['Haute saison', 160000, 3], [$rate->fresh()->label, $rate->fresh()->price_cents, $rate->fresh()->min_nights]);

        $this->relation(RatesRelationManager::class, $room)->callTableAction('delete', $rate);
        $this->assertModelMissing($rate);
    }

    // ---------- Chambres : photos ----------

    public function test_photos_list_shows_only_room_photos_and_can_delete(): void
    {
        $room = $this->room();
        $file = tempnam(sys_get_temp_dir(), 'ph').'.png';
        imagepng(imagecreatetruecolor(20, 20), $file);
        $media = $room->addMedia($file)->toMediaCollection('photos');

        $this->relation(PhotosRelationManager::class, $room)
            ->assertCanSeeTableRecords([$media])
            ->assertSee('Ko')
            ->callTableAction('delete', $media);
        $this->assertModelMissing($media);
    }

    // ---------- Chambres : unités ----------

    public function test_unit_status_change_is_refused_when_future_bookings_exist(): void
    {
        $room = $this->room();
        $unit = $room->units()->firstOrFail();
        $this->book($room, $this->future(5), $this->future(7));

        $this->relation(UnitsRelationManager::class, $room)
            ->callTableAction('status', $unit, data: ['status' => UnitStatus::Maintenance->value])
            ->assertNotified('Impossible');
        $this->assertSame(UnitStatus::Active, $unit->fresh()->status);
    }

    public function test_unit_status_change_and_removal_of_a_unit_with_history_retires_it(): void
    {
        $room = $this->room();
        $unit = $room->units()->firstOrFail();
        $this->relation(UnitsRelationManager::class, $room)
            ->callTableAction('status', $unit, data: ['status' => UnitStatus::Maintenance->value])
            ->assertNotified('Statut mis à jour');
        $this->assertSame(UnitStatus::Maintenance, $unit->fresh()->status);

        // unité avec un passé (blocage) : on la retire au lieu de la supprimer (l'historique reste)
        $unit->update(['status' => UnitStatus::Active]);
        $this->travelTo(now()->subDays(30));
        app(BlockRoomUnit::class)->handle($unit, new StayPeriod(today()->toDateString(), today()->addDays(2)->toDateString()), 'travaux');
        $this->travelBack();
        $this->relation(UnitsRelationManager::class, $room)->callTableAction('remove', $unit)->assertNotified('Unité retirée');
        $this->assertSame(UnitStatus::Retired, $unit->fresh()->status);
        $this->assertNotNull($unit->fresh());
    }

    // ---------- Chambres : suppression ----------

    public function test_room_deletion_is_refused_with_future_bookings_and_allowed_otherwise(): void
    {
        $busy = $this->room();
        $this->book($busy, $this->future(5), $this->future(7));
        Livewire::test(ListRooms::class)->callTableAction('delete', $busy)->assertNotified('Suppression impossible');
        $this->assertNotSoftDeleted($busy);

        $free = Room::query()->whereKeyNot($busy->id)->firstOrFail();
        Livewire::test(ListRooms::class)->callTableAction('delete', $free)->assertNotified('Chambre supprimée');
        $this->assertSoftDeleted($free);
    }

    // ---------- Fermetures ----------

    public function test_room_block_create_success_overlap_and_lift(): void
    {
        $room = $this->room();
        $unit = $room->units()->firstOrFail();
        Livewire::test(CreateRoomBlock::class)
            ->fillForm(['room_unit_id' => $unit->id, 'starts_on' => $this->future(20), 'ends_on' => $this->future(23), 'reason' => 'Peinture'])
            ->call('create')->assertHasNoFormErrors()->assertRedirect(RoomBlockResource::getUrl('index'));
        $block = RoomBlock::query()->where('reason', 'Peinture')->firstOrFail();
        $this->assertSame(3, $block->nights()->count());

        // même unité, nuits déjà prises → refus clair, rien créé
        Livewire::test(CreateRoomBlock::class)
            ->fillForm(['room_unit_id' => $unit->id, 'starts_on' => $this->future(22), 'ends_on' => $this->future(25), 'reason' => 'Doublon'])
            ->call('create')->assertNotified('Blocage impossible');
        $this->assertSame(0, RoomBlock::query()->where('reason', 'Doublon')->count());

        // date de fin avant le début
        Livewire::test(CreateRoomBlock::class)
            ->fillForm(['room_unit_id' => $unit->id, 'starts_on' => $this->future(30), 'ends_on' => $this->future(29)])
            ->call('create')->assertHasFormErrors(['ends_on']);

        Livewire::test(ListRoomBlocks::class)->callTableAction('lift', $block)->assertNotified('Blocage levé');
        $this->assertSame(0, RoomNight::query()->where('room_block_id', $block->id)->count());
        $this->assertInvariants();
    }

    // ---------- Clients ----------

    public function test_guest_edit_form_validates_and_saves(): void
    {
        $guest = $this->book($this->room(), $this->future(5), $this->future(7))->guest;
        Livewire::test(EditGuest::class, ['record' => $guest->getRouteKey()])
            ->assertFormSet(['email' => 'claire@example.com'])
            ->fillForm(['email' => 'pas-un-email', 'country' => 'FRA', 'first_name' => ''])
            ->call('save')->assertHasFormErrors(['email', 'country', 'first_name']);
        Livewire::test(EditGuest::class, ['record' => $guest->getRouteKey()])
            ->fillForm(['phone' => '+33 6 00 00 00 00', 'country' => 'FR', 'notes' => 'Allergie noix'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('Allergie noix', $guest->fresh()->notes);
    }

    // ---------- Utilisateurs ----------

    public function test_users_create_edit_password_rules_and_self_protection(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Samira', 'email' => 'samira@riad.local', 'role' => 'reception', 'is_active' => true, 'password' => 'court'])
            ->call('create')->assertHasFormErrors(['password']);
        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Samira', 'email' => $this->admin->email, 'role' => 'reception', 'password' => 'mot-de-passe-long'])
            ->call('create')->assertHasFormErrors(['email']);
        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Samira', 'email' => 'samira@riad.local', 'role' => 'reception', 'is_active' => true, 'password' => 'mot-de-passe-long'])
            ->call('create')->assertHasNoFormErrors();
        $u = User::query()->where('email', 'samira@riad.local')->firstOrFail();
        $this->assertTrue(Hash::check('mot-de-passe-long', $u->password));

        // mot de passe vide à la modification = inchangé
        Livewire::test(EditUser::class, ['record' => $u->getRouteKey()])
            ->fillForm(['name' => 'Samira B.', 'password' => ''])->call('save')->assertHasNoFormErrors();
        $this->assertTrue(Hash::check('mot-de-passe-long', $u->fresh()->password));
        $this->assertSame('Samira B.', $u->fresh()->name);

        // l'admin ne peut ni changer son propre rôle ni se désactiver
        Livewire::test(EditUser::class, ['record' => $this->admin->getRouteKey()])
            ->assertFormFieldIsDisabled('role')->assertFormFieldIsDisabled('is_active')
            ->fillForm(['role' => 'reception', 'is_active' => false])->call('save');
        $this->assertTrue($this->admin->fresh()->isAdmin());
        $this->assertTrue((bool) $this->admin->fresh()->is_active);
        $this->assertFalse(UserResource::canDelete($u));
    }

    // ---------- Lieux / avis ----------

    public function test_place_and_review_edit_pages_can_delete(): void
    {
        $place = Place::query()->firstOrFail();
        Livewire::test(EditPlace::class, ['record' => $place->getRouteKey()])->callAction('delete');
        $this->assertModelMissing($place);

        $review = Review::query()->firstOrFail();
        Livewire::test(EditReview::class, ['record' => $review->getRouteKey()])->callAction('delete');
        $this->assertModelMissing($review);
    }

    // ---------- Calendriers externes ----------

    public function test_ical_feed_creation_refuses_unsafe_urls(): void
    {
        $unit = RoomUnit::query()->firstOrFail();
        foreach (['http://127.0.0.1/cal.ics', 'file:///etc/passwd', 'https://localhost/x.ics'] as $url) {
            Livewire::test(CreateIcalFeed::class)
                ->fillForm(['room_unit_id' => $unit->id, 'name' => 'Airbnb', 'url' => $url, 'is_active' => true])
                ->call('create')->assertHasFormErrors(['url']);
        }
        $this->assertSame(0, IcalFeed::query()->count());
    }

    public function test_ical_sync_action_reports_success_and_error(): void
    {
        $unit = RoomUnit::query()->firstOrFail();
        $feed = IcalFeed::query()->create(['room_unit_id' => $unit->id, 'name' => 'Airbnb', 'url' => 'https://www.airbnb.com/calendar/ical/1.ics', 'is_active' => true]);
        $in = today()->addDays(40)->format('Ymd');
        $out = today()->addDays(42)->format('Ymd');
        Http::fake(['*' => Http::sequence()
            ->push("BEGIN:VCALENDAR\nBEGIN:VEVENT\nUID:a1\nDTSTART;VALUE=DATE:$in\nDTEND;VALUE=DATE:$out\nEND:VEVENT\nEND:VCALENDAR")
            ->push('down', 500)]);
        $this->app->instance('ical.resolver', fn (string $host) => ['54.0.0.1']);

        Livewire::test(ListIcalFeeds::class)->callTableAction('sync', $feed)->assertNotified('1 ajoutée(s), 0 retirée(s), 0 conflit(s)');
        $this->assertSame('ok', $feed->fresh()->last_status);
        Livewire::test(ListIcalFeeds::class)->callTableAction('sync', $feed);
        $this->assertSame('error', $feed->fresh()->last_status);
        $this->assertInvariants();
    }

    // ---------- Réservations d'expériences ----------

    public function test_experience_booking_status_buttons_and_stale_screen(): void
    {
        $x = Experience::factory()->create(['price_cents' => 30000, 'price_unit' => 'per_person', 'max_people' => 4, 'is_bookable_alone' => true, 'is_published' => true]);
        $eb = app(BookExperience::class)->handle($x, CarbonImmutable::today()->addDays(10), 2, ['first_name' => 'Ana', 'last_name' => 'Lopez', 'email' => 'ana@example.com', 'phone' => '+212600000001'], (string) Str::uuid());

        Livewire::test(ListExperienceBookings::class)->assertCanSeeTableRecords([$eb])->callTableAction('to_confirmed', $eb);
        $this->assertSame('confirmed', $eb->fresh()->status);
        Livewire::test(ListExperienceBookings::class)->callTableAction('to_completed', $eb);
        $this->assertSame('completed', $eb->fresh()->status);
        // terminée : plus aucun bouton ne la modifie (même si l'écran n'était pas à jour)
        Livewire::test(ListExperienceBookings::class)->assertTableActionHidden('to_cancelled', $eb)->assertTableActionHidden('to_confirmed', $eb);
        $this->assertSame('completed', $eb->fresh()->status);
        $this->assertFalse(ExperienceBookingResource::canCreate());
    }

    // ---------- Fiche réservation : cas d'échec ----------

    public function test_booking_screen_failures_are_explained_and_change_nothing(): void
    {
        $room = $this->room();
        $b = $this->book($room, $this->future(10), $this->future(12));
        $page = Livewire::test(ViewBooking::class, ['record' => $b->getRouteKey()]);
        $page->assertActionHidden('invoiceIssue'); // pas de facture pour une simple demande

        // nouvelles dates déjà prises par un autre client
        $this->book($room, $this->future(20), $this->future(22));
        $page->callAction('dates', data: ['check_in' => $this->future(20), 'check_out' => $this->future(22)])->assertNotified('Modification impossible');
        $this->assertSame($this->future(10), $b->fresh()->check_in->toDateString());

        // notes internes
        $page->callAction('notes', data: ['notes_internal' => 'Arrivée tardive'])->assertNotified('Notes enregistrées');
        $this->assertSame('Arrivée tardive', $b->fresh()->notes_internal);

        // annulée par un collègue pendant que l'écran est ouvert : « Confirmer » n'a plus d'effet
        app(TransitionBooking::class)->handle($b, BookingStatus::Cancelled, $this->admin->id);
        $page->callAction('to_confirmed')->assertActionHidden('to_confirmed');
        $this->assertSame(BookingStatus::Cancelled, $b->fresh()->status);
        $this->assertInvariants();
    }

    public function test_screen_left_open_while_a_colleague_cancels_does_not_crash_nor_invoice(): void
    {
        $b = $this->book($this->room(), $this->future(10), $this->future(12), ['status' => BookingStatus::Confirmed]);
        $page = Livewire::test(ViewBooking::class, ['record' => $b->getRouteKey()])->assertActionVisible('invoiceIssue');
        app(TransitionBooking::class)->handle($b, BookingStatus::Cancelled, $this->admin->id);
        $page->callAction('invoiceIssue')->assertActionHidden('invoiceIssue');
        $this->assertNull($b->fresh()->invoice);
    }

    public function test_change_unit_to_an_occupied_unit_is_refused(): void
    {
        $room = $this->room();
        $second = $room->units()->create(['code' => 'B', 'status' => UnitStatus::Active]);
        $b = $this->book($room, $this->future(10), $this->future(12));
        $other = $this->book($room, $this->future(10), $this->future(12)); // prend l'unité B
        $line = $b->rooms()->firstOrFail();
        $target = $line->room_unit_id === $second->id ? $room->units()->whereKeyNot($second->id)->firstOrFail() : $second;

        Livewire::test(ViewBooking::class, ['record' => $b->getRouteKey()])
            ->callAction('unit', data: ['line' => $line->id, 'unit' => $target->id])->assertNotified('Changement impossible');
        $this->assertSame($line->room_unit_id, $line->fresh()->room_unit_id);
        $this->assertNotSame($other->id, $b->id);
        $this->assertInvariants();
    }

    // ---------- Planning ----------

    public function test_planning_navigation_and_checked_in_colour(): void
    {
        $room = $this->room();
        $b = $this->book($room, today()->toDateString(), $this->future(2), ['status' => BookingStatus::Confirmed]);
        app(TransitionBooking::class)->handle($b, BookingStatus::CheckedIn, $this->admin->id);

        Livewire::test(Calendar::class)
            ->assertSee('#1d4ed8')
            ->call('shift', 21)->assertSet('start', today()->addDays(21)->toDateString())
            ->call('today')->assertSet('start', today()->toDateString())
            ->set('start', 'n\'importe quoi')->assertSet('start', today()->toDateString());
    }

    // ---------- Règles fixes ----------

    public function test_read_only_screens_cannot_be_edited_or_deleted(): void
    {
        $b = $this->book($this->room(), $this->future(5), $this->future(7));
        $log = ActivityLog::query()->firstOrFail();
        $this->assertFalse(ActivityLogResource::canEdit($log));
        $this->assertFalse(ActivityLogResource::canDelete($log));
        $this->assertFalse(BookingResource::canEdit($b));
    }

    // ---------- Photos envoyées depuis les formulaires ----------

    public function test_photos_uploaded_in_room_and_experience_forms_are_attached_and_bad_files_refused(): void
    {
        Storage::fake('local');
        $room = $this->room();
        $before = $room->getMedia('photos')->count();
        Livewire::test(EditRoom::class, ['record' => $room->getRouteKey()])
            ->set('data.new_photos', [UploadedFile::fake()->image('patio.jpg', 1200, 800), UploadedFile::fake()->image('lit.png', 900, 600)])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame($before + 2, $room->fresh()->getMedia('photos')->count());

        Livewire::test(EditRoom::class, ['record' => $room->getRouteKey()])
            ->set('data.new_photos', [UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf')])
            ->call('save')->assertHasFormErrors(['new_photos']);
        $this->assertSame($before + 2, $room->fresh()->getMedia('photos')->count());

        $x = Experience::query()->firstOrFail();
        Livewire::test(EditExperience::class, ['record' => $x->getRouteKey()])
            ->set('data.new_photos', UploadedFile::fake()->image('hammam.webp', 800, 600))
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame(1, $x->fresh()->getMedia('photo')->count());

        // un chemin qui n'existe plus est ignoré sans erreur
        PhotoUploads::attach($room, ['uploads-tmp/disparu.jpg', 42], 'photos');
        $this->assertSame($before + 2, $room->fresh()->getMedia('photos')->count());
    }

    public function test_photos_on_room_creation(): void
    {
        Storage::fake('local');
        Livewire::test(CreateRoom::class)
            ->fillForm(['name' => 'Laymoun', 'slug' => 'laymoun', 'type' => 'Chambre double', 'max_adults' => 2, 'max_children' => 1,
                'max_guests' => 3, 'base_price_cents' => '1650', 'photo_position' => '50% 50%', 'position' => 3, 'is_published' => true])
            ->set('data.new_photos', [UploadedFile::fake()->image('a.jpg', 1000, 700)])
            ->call('create')->assertHasNoFormErrors();
        $this->assertSame(1, Room::query()->where('slug', 'laymoun')->firstOrFail()->getMedia('photos')->count());
        Storage::disk('local')->assertDirectoryEmpty('uploads-tmp');
    }

    public function test_experience_creation_with_photo_and_payment_list_on_booking(): void
    {
        Storage::fake('local');
        Livewire::test(CreateExperience::class)
            ->fillForm(['title' => 'Cours de cuisine', 'slug' => 'cours-cuisine', 'duration_minutes' => 180, 'price_cents' => '600', 'price_unit' => 'per_person', 'max_people' => 6])
            ->set('data.new_photos', UploadedFile::fake()->image('tajine.jpg', 1000, 700))
            ->call('create')->assertHasNoFormErrors();
        $x = Experience::query()->where('slug', 'cours-cuisine')->firstOrFail();
        $this->assertSame([60000, 1], [$x->price_cents, $x->getMedia('photo')->count()]);

        // paiements affichés sur la fiche réservation, chaque statut avec sa couleur
        $b = $this->book($this->room(), $this->future(10), $this->future(12));
        foreach (['succeeded', 'failed', 'pending'] as $i => $st) {
            $b->payments()->forceCreate(['booking_id' => $b->id, 'provider' => 'cmi', 'order_id' => $b->reference.'-'.$i, 'amount_cents' => 1000, 'currency' => 'MAD', 'status' => $st]);
        }
        Livewire::test(ViewBooking::class, ['record' => $b->getRouteKey()])
            ->assertSee(Payment::STATUSES['succeeded'])->assertSee(Payment::STATUSES['failed'])->assertSee('CMI');
    }
}
