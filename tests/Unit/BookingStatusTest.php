<?php

namespace Tests\Unit;

use App\Enums\BookingStatus;
use PHPUnit\Framework\TestCase;

class BookingStatusTest extends TestCase
{
    public function test_cancelled_booking_cannot_be_revived(): void
    {
        foreach (BookingStatus::cases() as $to) {
            $this->assertFalse(BookingStatus::Cancelled->canTransitionTo($to));
            $this->assertFalse(BookingStatus::Expired->canTransitionTo($to));
        }
    }

    public function test_main_flow(): void
    {
        $this->assertTrue(BookingStatus::Pending->canTransitionTo(BookingStatus::Confirmed));
        $this->assertTrue(BookingStatus::Confirmed->canTransitionTo(BookingStatus::CheckedIn));
        $this->assertTrue(BookingStatus::CheckedIn->canTransitionTo(BookingStatus::Completed));
        $this->assertFalse(BookingStatus::Pending->canTransitionTo(BookingStatus::Completed));
    }

    public function test_only_occupying_statuses_hold_nights(): void
    {
        $this->assertTrue(BookingStatus::Pending->holdsNights());
        $this->assertTrue(BookingStatus::Completed->holdsNights());
        $this->assertFalse(BookingStatus::Cancelled->holdsNights());
        $this->assertFalse(BookingStatus::Expired->holdsNights());
        $this->assertFalse(BookingStatus::NoShow->holdsNights());
    }
}
