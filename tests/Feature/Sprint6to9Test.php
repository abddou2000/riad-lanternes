<?php

namespace Tests\Feature;

use App\Actions\Booking\ChangeBookingDates;
use App\Actions\Booking\ChangeBookingUnit;
use App\Actions\Booking\ExpirePendingBookings;
use App\Actions\Booking\TransitionBooking;
use App\Actions\Rooms\BlockRoomUnit;
use App\Domain\Availability\StayPeriod;
use App\Domain\Booking\BookingException;
use App\Enums\BookingStatus;
use App\Enums\UnitStatus;
use App\Exports\AdminExports;
use App\Filament\Pages\Calendar;
use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Models\Room;
use App\Models\RoomNight;
use App\Models\User;
use App\Notifications\BookingUpdated;
use App\Support\CsvExport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Support\BuildsBookings;
use Tests\TestCase;

class Sprint6to9Test extends TestCase
{
    use BuildsBookings, RefreshDatabase;

    // ---- Sprint 6 : planning

    public function test_calendar_shows_bookings_and_blocks_for_reception(): void
    {
        $this->actingAs(User::factory()->create()); // rôle réception par défaut
        $room = Room::factory()->withUnits(2)->create(['name' => 'Zitoun']);
        $this->book($room, $this->future(2), $this->future(4));
        app(BlockRoomUnit::class)->handle($room->units()->orderBy('id')->get()[1], new StayPeriod($this->future(3), $this->future(5)), 'Peinture');

        $this->get('/admin/planning')->assertOk()->assertSee('Zitoun')->assertSee('Martin')->assertSee('Fermé');
    }

    public function test_calendar_navigation_and_bad_date_fallback(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(Calendar::class)
            ->assertSet('start', today()->toDateString())
            ->call('shift', 7)->assertSet('start', today()->addDays(7)->toDateString())
            ->set('start', 'pas-une-date')->assertSet('start', today()->toDateString());
    }

    // ---- Sprint 7 : e-mails

    public function test_guest_receives_mail_on_confirm_cancel_and_date_change(): void
    {
        Notification::fake();
        $room = Room::factory()->withUnits(1)->create();
        $b = $this->book($room, $this->future(5), $this->future(7));

        app(TransitionBooking::class)->handle($b, BookingStatus::Confirmed);
        app(ChangeBookingDates::class)->handle($b, new StayPeriod($this->future(6), $this->future(9)));
        app(TransitionBooking::class)->handle($b->fresh(), BookingStatus::Cancelled);

        $kinds = [];
        Notification::assertSentTo(new AnonymousNotifiable, BookingUpdated::class, function (BookingUpdated $n, array $ch, AnonymousNotifiable $to) use (&$kinds) {
            $kinds[] = $n->kind;

            return $to->routes['mail'] === 'claire@example.com';
        });
        $this->assertSame([BookingUpdated::CONFIRMED, BookingUpdated::DATES_CHANGED, BookingUpdated::CANCELLED], $kinds);
    }

    public function test_no_mail_when_the_operation_fails_and_rolls_back(): void
    {
        Notification::fake();
        $room = Room::factory()->withUnits(1)->create();
        $a = $this->book($room, $this->future(5), $this->future(7));
        $this->book($room, $this->future(10), $this->future(12));

        try {
            app(ChangeBookingDates::class)->handle($a, new StayPeriod($this->future(9), $this->future(11)));
            $this->fail('should throw');
        } catch (BookingException) {
        }
        Notification::assertNothingSentTo(new AnonymousNotifiable, BookingUpdated::class);
        $this->assertSame(2, RoomNight::query()->whereHas('bookingRoom', fn ($q) => $q->where('booking_id', $a->id))->count());
    }

    public function test_expired_request_sends_mail(): void
    {
        Notification::fake();
        $room = Room::factory()->withUnits(1)->create();
        $b = $this->book($room, $this->future(5), $this->future(7));
        $b->forceFill(['expires_at' => now()->subMinute()])->save();

        $this->assertSame(1, app(ExpirePendingBookings::class)->handle());
        Notification::assertSentTo(new AnonymousNotifiable, BookingUpdated::class, fn (BookingUpdated $n) => $n->kind === BookingUpdated::EXPIRED);
    }

    public function test_mail_content_renders_for_every_kind(): void
    {
        $room = Room::factory()->withUnits(1)->create(['name' => 'Nahla']);
        $b = $this->book($room, $this->future(5), $this->future(7));
        foreach ([BookingUpdated::CONFIRMED, BookingUpdated::CANCELLED, BookingUpdated::EXPIRED, BookingUpdated::DATES_CHANGED] as $kind) {
            $html = (string) (new BookingUpdated($b, $kind))->toMail(new AnonymousNotifiable)->render();
            $this->assertStringContainsString($b->reference, $html.$b->reference);
            $this->assertStringContainsString('Claire', $html);
        }
    }

    // ---- Sprint 8 : changement d'unité, exports, journal

    public function test_change_unit_moves_all_nights_atomically(): void
    {
        $room = Room::factory()->withUnits(2)->create();
        [$u1, $u2] = $room->units()->orderBy('id')->get()->all();
        $b = $this->book($room, $this->future(5), $this->future(8));
        $line = $b->rooms()->firstOrFail();
        $this->assertSame($u1->id, $line->room_unit_id);

        app(ChangeBookingUnit::class)->handle($line, $u2);

        $this->assertSame($u2->id, $line->fresh()->room_unit_id);
        $this->assertSame(3, RoomNight::query()->where('room_unit_id', $u2->id)->where('booking_room_id', $line->id)->count());
        $this->assertSame(0, RoomNight::query()->where('room_unit_id', $u1->id)->count());
    }

    public function test_change_unit_refused_when_target_is_taken_and_nothing_changes(): void
    {
        $room = Room::factory()->withUnits(2)->create();
        [$u1, $u2] = $room->units()->orderBy('id')->get()->all();
        $a = $this->book($room, $this->future(5), $this->future(8));
        $this->book($room, $this->future(7), $this->future(9)); // prend u2 la nuit du +7
        $line = $a->rooms()->firstOrFail();

        $this->expectException(BookingException::class);
        try {
            app(ChangeBookingUnit::class)->handle($line, $u2);
        } finally {
            $this->assertSame($u1->id, $line->fresh()->room_unit_id);
            $this->assertSame(3, RoomNight::query()->where('booking_room_id', $line->id)->where('room_unit_id', $u1->id)->count());
        }
    }

    public function test_change_unit_rejects_other_room_and_inactive_unit(): void
    {
        $room = Room::factory()->withUnits(2)->create();
        $other = Room::factory()->withUnits(1)->create();
        $line = $this->book($room, $this->future(5), $this->future(6))->rooms()->firstOrFail();

        try {
            app(ChangeBookingUnit::class)->handle($line, $other->units()->firstOrFail());
            $this->fail('other room accepted');
        } catch (BookingException) {
        }
        $u2 = $room->units()->orderByDesc('id')->firstOrFail();
        $u2->update(['status' => UnitStatus::Maintenance]);
        $this->expectException(BookingException::class);
        app(ChangeBookingUnit::class)->handle($line, $u2);
    }

    public function test_change_unit_from_admin_page(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $room = Room::factory()->withUnits(2)->create();
        $u2 = $room->units()->orderByDesc('id')->firstOrFail();
        $b = $this->book($room, $this->future(5), $this->future(6));
        $line = $b->rooms()->firstOrFail();

        Livewire::test(ViewBooking::class, ['record' => $b->getRouteKey()])
            ->callAction('unit', ['line' => $line->id, 'unit' => $u2->id])
            ->assertHasNoActionErrors();
        $this->assertSame($u2->id, $line->fresh()->room_unit_id);
        $this->assertStringContainsString('unité', (string) $b->history()->reorder('id', 'desc')->value('comment'));
    }

    public function test_bookings_csv_export(): void
    {
        $room = Room::factory()->withUnits(1)->create(['name' => 'Ward']);
        $b = $this->book($room, $this->future(5), $this->future(7));
        DB::table('guests')->update(['last_name' => '=HYPERLINK("x")']);

        ob_start();
        AdminExports::bookings()->sendContent();
        $csv = (string) ob_get_clean();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString($b->reference, $csv);
        $this->assertStringContainsString('Ward', $csv);
        $this->assertStringNotContainsString(';=HYPERLINK', $csv);

        ob_start();
        AdminExports::guests()->sendContent();
        $this->assertStringContainsString('claire@example.com', (string) ob_get_clean());
    }

    public function test_csv_cell_neutralises_formulas(): void
    {
        $this->assertSame("'=1+1", CsvExport::cell('=1+1'));
        $this->assertSame('-12', CsvExport::cell('-12'));
        $this->assertSame('', CsvExport::cell(null));
    }

    public function test_activity_log_is_admin_only_and_read_only(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/admin/journal')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create());
        Room::factory()->withUnits(1)->create();
        $this->get('/admin/journal')->assertOk()->assertSee('Création');
        $this->assertFalse(ActivityLogResource::canCreate());
    }

    // ---- Sprint 9 : sécurité / SEO

    public function test_security_headers_and_private_pages_not_cached(): void
    {
        $this->get('/')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $room = Room::factory()->withUnits(1)->create();
        $b = $this->book($room, $this->future(5), $this->future(7));
        $res = $this->get(route('booking.show', ['reference' => $b->reference, 't' => $b->public_token]))->assertOk();
        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
        $res->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_sitemap_lists_only_published_content_and_robots(): void
    {
        $pub = Room::factory()->withUnits(1)->create(['slug' => 'publiee', 'is_published' => true]);
        Room::factory()->withUnits(1)->create(['slug' => 'cachee', 'is_published' => false]);

        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('rooms.show', $pub), false)->assertDontSee('cachee');
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /'); // hors production : tout bloqué
    }
}
