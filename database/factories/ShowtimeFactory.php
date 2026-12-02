<?php

namespace Database\Factories;

use App\Models\Film;
use App\Models\Showtime;
use App\Models\Studio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Showtime>
 */
class ShowtimeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'film_id' => Film::factory(),
            'studio_id' => Studio::factory(),
            'show_date' => now()->addDay()->toDateString(),
            'start_time' => '19:00:00',
            'price_weekday' => 40000,
            'price_weekend' => 50000,
        ];
    }
}
