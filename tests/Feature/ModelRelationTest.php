<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Film;
use App\Models\Payment;
use App\Models\Showtime;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationTest extends TestCase
{
    use RefreshDatabase;

    private function makeBookingWithSeat(): array
    {
        $showtime = Showtime::factory()->create();
        $seat = $showtime->studio->seats()->first();
        $booking = Booking::factory()->for($showtime)->create();
        $bookingSeat = BookingSeat::factory()->forBookingSeat($booking, $seat)->create();

        return [$showtime, $seat, $booking, $bookingSeat];
    }

    public function test_relasi_cinema_studio_seat_showtime_film(): void
    {
        $studio = Studio::factory()->create();
        $film = Film::factory()->create();
        $showtime = Showtime::factory()->for($studio)->for($film)->create();

        $this->assertTrue($studio->cinema->studios->contains($studio));
        $this->assertTrue($studio->seats->first()->studio->is($studio));
        $this->assertTrue($studio->showtimes->contains($showtime));
        $this->assertTrue($film->showtimes->contains($showtime));
        $this->assertTrue($showtime->film->is($film));
        $this->assertTrue($showtime->studio->is($studio));
    }

    public function test_relasi_user_booking_booking_seat_payment(): void
    {
        [$showtime, $seat, $booking, $bookingSeat] = $this->makeBookingWithSeat();
        $payment = Payment::factory()->for($booking)->create(['raw_response' => ['status_code' => '201']]);

        $user = $booking->user;
        $this->assertInstanceOf(User::class, $user);
        $this->assertTrue($user->bookings->contains($booking));
        $this->assertTrue($showtime->bookings->contains($booking));
        $this->assertTrue($showtime->bookingSeats->contains($bookingSeat));
        $this->assertTrue($booking->bookingSeats->first()->seat->is($seat));
        $this->assertTrue($seat->bookingSeats->contains($bookingSeat));
        $this->assertTrue($booking->payment->is($payment));
        $this->assertTrue($payment->booking->is($booking));
        $this->assertSame(['status_code' => '201'], $payment->fresh()->raw_response);
        $this->assertSame(BookingStatus::Pending, $booking->status);
    }

    public function test_kursi_yang_sama_pada_jadwal_yang_sama_tidak_bisa_dipesan_dua_kali(): void
    {
        [$showtime, $seat] = $this->makeBookingWithSeat();
        $otherBooking = Booking::factory()->for($showtime)->create();

        $this->expectException(UniqueConstraintViolationException::class);

        BookingSeat::factory()->forBookingSeat($otherBooking, $seat)->create();
    }

    public function test_booking_code_duplikat_ditolak(): void
    {
        Booking::factory()->create(['booking_code' => 'CTX-SAMA']);

        $this->expectException(UniqueConstraintViolationException::class);

        Booking::factory()->create(['booking_code' => 'CTX-SAMA']);
    }

    public function test_satu_booking_hanya_boleh_punya_satu_payment(): void
    {
        $booking = Booking::factory()->create();
        Payment::factory()->for($booking)->create();

        $this->expectException(UniqueConstraintViolationException::class);

        Payment::factory()->for($booking)->create();
    }

    public function test_film_yang_masih_punya_jadwal_tidak_bisa_dihapus(): void
    {
        $showtime = Showtime::factory()->create();

        $this->expectException(QueryException::class);

        $showtime->film->delete();
    }

    public function test_role_tidak_bisa_diisi_lewat_mass_assignment(): void
    {
        $user = User::create([
            'name' => 'Penyusup',
            'email' => 'penyusup@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $this->assertFalse($user->fresh()->isAdmin());
    }
}
