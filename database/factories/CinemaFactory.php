<?php

namespace Database\Factories;

use App\Models\Cinema;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cinema>
 */
class CinemaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'CineTix '.fake()->unique()->city(),
            'city' => fake()->city(),
            'address' => fake()->streetAddress(),
        ];
    }
}
