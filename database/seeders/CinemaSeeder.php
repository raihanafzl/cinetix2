<?php

namespace Database\Seeders;

use App\Enums\StudioType;
use App\Models\Cinema;
use Illuminate\Database\Seeder;

class CinemaSeeder extends Seeder
{
    /**
     * 2 bioskop, 4 studio. Kursi dibuat otomatis oleh Studio::created.
     */
    public function run(): void
    {
        $cinemas = [
            [
                'data' => ['name' => 'CineTix Grand Mall', 'city' => 'Jakarta', 'address' => 'Jl. Jend. Sudirman No. 1, Jakarta Pusat'],
                'studios' => [
                    ['name' => 'Studio 1', 'type' => StudioType::Regular, 'rows' => 8, 'seats_per_row' => 10],
                    ['name' => 'Studio IMAX', 'type' => StudioType::Imax, 'rows' => 10, 'seats_per_row' => 14],
                ],
            ],
            [
                'data' => ['name' => 'CineTix Paris Van Java', 'city' => 'Bandung', 'address' => 'Jl. Sukajadi No. 131, Bandung'],
                'studios' => [
                    ['name' => 'Studio 1', 'type' => StudioType::Regular, 'rows' => 8, 'seats_per_row' => 10],
                    ['name' => 'Studio Premiere', 'type' => StudioType::Premiere, 'rows' => 5, 'seats_per_row' => 6],
                ],
            ],
        ];

        foreach ($cinemas as $item) {
            $cinema = Cinema::create($item['data']);

            foreach ($item['studios'] as $studio) {
                $cinema->studios()->create($studio);
            }
        }
    }
}
