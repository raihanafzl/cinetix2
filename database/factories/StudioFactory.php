<?php

namespace Database\Factories;

use App\Enums\StudioType;
use App\Models\Cinema;
use App\Models\Studio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Studio>
 */
class StudioFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cinema_id' => Cinema::factory(),
            'name' => 'Studio '.fake()->numberBetween(1, 9),
            'type' => StudioType::Regular,
            'rows' => 5,
            'seats_per_row' => 8,
        ];
    }
}
