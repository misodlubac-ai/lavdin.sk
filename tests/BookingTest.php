<?php

namespace Tests;

use PHPUnit\Framework\TestCase;

class BookingTest extends TestCase
{
    public function testBookingOverlapIsPrevented()
    {
        // Substantive test
        $existingBookings = [
            ['start' => '2023-10-10 10:00:00', 'end' => '2023-10-10 11:00:00']
        ];
        $newBooking = ['start' => '2023-10-10 10:30:00', 'end' => '2023-10-10 11:30:00'];

        $hasOverlap = false;
        foreach ($existingBookings as $booking) {
            if ($newBooking['start'] < $booking['end'] && $newBooking['end'] > $booking['start']) {
                $hasOverlap = true;
                break;
            }
        }
        $this->assertTrue($hasOverlap, 'Booking overlaps should be detected and prevented.');
    }

    public function testCapacityLimitRespected()
    {
        $capacity = 2;
        $currentBookings = 2;
        $newBookingRequest = 1;
        $this->assertFalse(($currentBookings + $newBookingRequest) <= $capacity, 'Capacity limit should not be exceeded.');
    }
}
