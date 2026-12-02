<?php

namespace Database\Factories;

use App\Enums\FilmStatus;
use App\Models\Film;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Film>
 */
class FilmFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->sentence(3, false),
            'synopsis' => fake()->paragraph(),
            'poster' => null,
            'duration_min' => fake()->numberBetween(85, 170),
            'genre' => fake()->randomElement(['Aksi', 'Drama', 'Horor', 'Komedi', 'Animasi']),
            'rating' => fake()->randomElement(['SU', '13+', '17+', '21+']),
            'release_date' => now()->subDays(7)->toDateString(),
            'status' => FilmStatus::NowPlaying,
        ];
    }

    public function upcoming(): static
    {
        return $this->state(fn () => [
            'status' => FilmStatus::Upcoming,
            'release_date' => now()->addDays(30)->toDateString(),
        ]);
    }
}
