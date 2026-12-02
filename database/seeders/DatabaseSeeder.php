<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Tidak memakai WithoutModelEvents: event Studio::created dibutuhkan
     * untuk membuat kursi otomatis.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CinemaSeeder::class,
            FilmSeeder::class,
            ShowtimeSeeder::class,
        ]);
    }
}
