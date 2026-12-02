<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Models\BookingSeat;

class ExpireBookingsCommandTest extends BookingTestCase
{
    public function test_command_hanya_melepas_booking_yang_lewat_waktu(): void
    {
        $expired = $this->existingBooking(BookingStatus::Pending, ['A1'], now()->subSecond());
        $active = $this->existingBooking(BookingStatus::Pending, ['A2'], now()->addMinutes(5));
        $paid = $this->existingBooking(BookingStatus::Paid, ['A3'], now()->subHour());

        $this->artisan('bookings:expire')
            ->expectsOutput('1 pemesanan kedaluwarsa dilepas.')
            ->assertSuccessful();

        $this->assertSame(BookingStatus::Expired, $expired->fresh()->status);
        $this->assertSame(0, $expired->bookingSeats()->count());

        $this->assertSame(BookingStatus::Pending, $active->fresh()->status);
        $this->assertSame(BookingStatus::Paid, $paid->fresh()->status);
        $this->assertSame(2, BookingSeat::count());
    }

    public function test_command_terjadwal_tiap_menit(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('bookings:expire')
            ->assertSuccessful();
    }
}
