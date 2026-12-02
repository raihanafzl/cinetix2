<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Showtime;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'showtime_id' => Showtime::factory(),
            'booking_code' => 'CTX-'.Str::upper(Str::random(8)),
            'total_price' => 40000,
            'status' => BookingStatus::Pending,
            'expires_at' => now()->addMinutes(10),
            'paid_at' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'status' => BookingStatus::Paid,
            'paid_at' => now(),
        ]);
    }
}
