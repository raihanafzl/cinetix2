<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Film;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Waktu dibekukan: Jumat, 4 Desember 2026 pukul 10:00.
 * Jadwal default: Sabtu 5 Des 19:00 (harga weekend).
 */
abstract class BookingTestCase extends TestCase
{
    use RefreshDatabase;

    protected Studio $studio;

    protected Showtime $showtime;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');

        $this->studio = Studio::factory()->create(['rows' => 3, 'seats_per_row' => 4]);
        $this->showtime = Showtime::factory()
            ->for($this->studio)
            ->for(Film::factory()->create(['title' => 'Film Uji', 'duration_min' => 100]))
            ->create([
                'show_date' => '2026-12-05',
                'start_time' => '19:00:00',
                'price_weekday' => 40000,
                'price_weekend' => 50000,
            ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    protected function seat(string $code, ?Studio $studio = null): Seat
    {
        return ($studio ?? $this->studio)->seats()
            ->where('row_label', substr($code, 0, 1))
            ->where('number', (int) substr($code, 1))
            ->firstOrFail();
    }

    /** @return array<int, int> */
    protected function seatIds(string ...$codes): array
    {
        return array_map(fn ($c) => $this->seat($c)->id, $codes);
    }

    /** Booking yang sudah ada untuk kursi tertentu. */
    protected function existingBooking(BookingStatus $status, array $codes, ?Carbon $expiresAt = null): Booking
    {
        $booking = Booking::factory()->for($this->showtime)->create([
            'status' => $status,
            'expires_at' => $expiresAt ?? now()->addMinutes(5),
            'paid_at' => $status === BookingStatus::Paid ? now() : null,
        ]);

        foreach ($codes as $code) {
            BookingSeat::factory()->forBookingSeat($booking, $this->seat($code))->create();
        }

        return $booking;
    }

    protected function book(User $user, array $seatIds, ?Showtime $showtime = null)
    {
        $showtime ??= $this->showtime;

        return $this->actingAs($user)
            ->from(route('seats.show', $showtime))
            ->post(route('seats.store', $showtime), ['seats' => $seatIds]);
    }
}
