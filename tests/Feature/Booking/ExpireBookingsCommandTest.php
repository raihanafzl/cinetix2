<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\User;
use Illuminate\Support\Carbon;

class ExpireBookingsCommandTest extends BookingTestCase
{
    public function test_booking_expired_membebaskan_kursi(): void
    {
        $alice = User::factory()->create();
        $budi = User::factory()->create();

        // 1. Alice menahan A1 pukul 10:00 (berlaku s.d. 10:10).
        $this->book($alice, $this->seatIds('A1'))->assertSessionMissing('error');
        $held = Booking::sole();

        // Selama masih ditahan, Budi tidak bisa memesan A1.
        $this->book($budi, $this->seatIds('A1'))->assertSessionHas('error');

        // 2. Waktu lewat batas, scheduler menjalankan command.
        Carbon::setTestNow('2026-12-04 10:11:00');
        $this->artisan('bookings:expire')->expectsOutput('1 pemesanan kedaluwarsa dilepas.')->assertSuccessful();

        // 3. Booking Alice expired, baris kursinya terhapus, riwayat tetap ada.
        $held->refresh();
        $this->assertSame(BookingStatus::Expired, $held->status);
        $this->assertSame(0, $held->bookingSeats()->count());
        $this->assertSame(0, BookingSeat::count());

        // 4. Denah menampilkan A1 tersedia lagi.
        $html = $this->actingAs($budi)->get(route('seats.show', $this->showtime))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/data-seat="A1"\s+data-status="tersedia"/', $html);

        // 5. Budi berhasil memesan A1.
        $this->book($budi, $this->seatIds('A1'))->assertSessionMissing('error');

        $this->assertSame(1, $budi->bookings()->where('status', BookingStatus::Pending)->count());
        $this->assertSame(2, Booking::count());
        $this->assertSame(1, BookingSeat::where('seat_id', $this->seat('A1')->id)->count());
    }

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
