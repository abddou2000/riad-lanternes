<?php

namespace Tests\Integration;

use App\Actions\Booking\CreateBooking;
use App\Actions\Booking\ExpirePendingBookings;
use App\Actions\Booking\TransitionBooking;
use App\Domain\Availability\StayPeriod;
use App\Domain\Booking\BookingException;
use App\Domain\Booking\BookingRequest;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Notifications\BookingReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Sprint 17 — vraie file d'attente « database » (comme sur Hostinger) + vrai worker + transport mail « array ».
 */
class QueuedMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['queue.default' => 'database']);
    }

    private function request(Room $room, string $in, string $locale = 'fr', int $nights = 2): BookingRequest
    {
        return new BookingRequest(
            period: StayPeriod::fromNights($in, $nights), adults: 2, children: 0, roomIds: [$room->id],
            guest: ['first_name' => 'Ana', 'last_name' => 'Test', 'email' => "ana.$locale@example.com", 'locale' => $locale],
        );
    }

    /** Même enchaînement que le contrôleur public : action, puis e-mails si la demande est nouvelle. */
    private function create(BookingRequest $req): Booking
    {
        $b = app(CreateBooking::class)->handle($req);
        if ($b->wasRecentlyCreated) {
            BookingReceived::dispatchFor($b);
        }

        return $b;
    }

    private function jobs(): int
    {
        return DB::table('jobs')->count();
    }

    private function work(): void
    {
        Artisan::call('queue:work', ['--stop-when-empty' => true, '--tries' => 3]);
    }

    /** @return list<array{to:string,subject:string,body:string}> */
    private function sent(): array
    {
        return collect(app('mailer')->getSymfonyTransport()->messages())->map(fn ($m) => [
            'to' => $m->getOriginalMessage()->getTo()[0]->getAddress(),
            'subject' => $m->getOriginalMessage()->getSubject(),
            'body' => (string) $m->getOriginalMessage()->getTextBody().(string) $m->getOriginalMessage()->getHtmlBody(),
        ])->values()->all();
    }

    public function test_booking_mails_wait_in_the_queue_then_go_out_in_the_guest_language(): void
    {
        $room = Room::factory()->withUnits(2)->create();
        $fr = $this->create($this->request($room, today()->addDays(10)->toDateString()));
        $en = $this->create($this->request($room, today()->addDays(10)->toDateString(), 'en'));

        $this->assertSame(4, $this->jobs(), 'client + réception, pour chaque demande');
        $this->assertSame([], $this->sent(), 'rien ne part avant le worker');

        $this->work();
        $this->assertSame(0, $this->jobs());
        $this->assertSame(0, DB::table('failed_jobs')->count());

        $mails = collect($this->sent())->keyBy('to');
        $this->assertCount(3, $mails->keys()); // 2 clients + adresse du riad (2 mails)
        $this->assertStringContainsString("demande {$fr->reference} bien reçue", $mails['ana.fr@example.com']['subject']);
        $this->assertStringContainsString("request {$en->reference} received", $mails['ana.en@example.com']['subject']);
        $this->assertStringNotContainsString('bien reçue', $mails['ana.en@example.com']['body']);
    }

    public function test_status_changes_mail_the_guest_after_the_worker_runs(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $b = $this->create($this->request($room, today()->addDays(10)->toDateString(), 'en'));
        $this->work();
        app('mailer')->getSymfonyTransport()->flush();

        app(TransitionBooking::class)->handle($b, BookingStatus::Confirmed);
        $this->assertSame(1, $this->jobs());
        $this->work();
        $this->assertSame(0, $this->jobs());
        app(TransitionBooking::class)->handle($b->fresh(), BookingStatus::Cancelled);
        $this->work();

        $subjects = array_column($this->sent(), 'subject');
        $this->assertCount(2, $subjects);
        $this->assertStringContainsString("booking {$b->reference} confirmed", $subjects[0]);
        $this->assertStringContainsString("booking {$b->reference} cancelled", $subjects[1]);
    }

    public function test_nothing_is_queued_when_the_transaction_rolls_back(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        try {
            DB::transaction(function () use ($room) {
                $this->create($this->request($room, today()->addDays(10)->toDateString()));
                throw new \RuntimeException('panne après création');
            });
        } catch (\RuntimeException) {
        }
        $this->assertSame(0, Booking::query()->count());
        $this->assertSame(0, $this->jobs(), 'aucun e-mail pour une demande qui n\'existe pas');
    }

    public function test_a_refused_booking_sends_nothing(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $this->create($this->request($room, today()->addDays(10)->toDateString()));
        $before = $this->jobs();
        $this->assertSame(2, $before);
        try {
            $this->create($this->request($room, today()->addDays(11)->toDateString()));
            $this->fail('aurait dû être refusée');
        } catch (BookingException) {
        }
        $this->assertSame($before, $this->jobs());
    }

    public function test_expired_requests_mail_the_guest(): void
    {
        $room = Room::factory()->withUnits(1)->create();
        $b = $this->create($this->request($room, today()->addDays(10)->toDateString()));
        $this->work();
        app('mailer')->getSymfonyTransport()->flush();
        $b->forceFill(['expires_at' => now()->subMinute()])->save();

        $this->assertSame(1, app(ExpirePendingBookings::class)->handle());
        $this->work();
        $this->assertSame(BookingStatus::Expired, $b->fresh()->status);
        $this->assertStringContainsString("demande {$b->reference} expirée", $this->sent()[0]['subject']);
    }
}
