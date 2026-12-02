<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Seat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Butuh booking_id dan seat_id yang konsisten (seat dari studio showtime yang sama),
 * jadi gunakan helper forBookingSeat() alih-alih nilai default acak.
 *
 * @extends Factory<BookingSeat>
 */
class BookingSeatFactory extends Factory
{
    public function definition(): array
    {
        return [
            'price' => 40000,
        ];
    }

    public function forBookingSeat(Booking $booking, Seat $seat): static
    {
        return $this->state(fn () => [
            'booking_id' => $booking->id,
            'showtime_id' => $booking->showtime_id,
            'seat_id' => $seat->id,
        ]);
    }
}
