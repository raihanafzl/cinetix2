<?php

namespace Database\Seeders;

use App\Enums\FilmStatus;
use App\Enums\StudioType;
use App\Models\Film;
use App\Models\Showtime;
use App\Models\Studio;
use Illuminate\Database\Seeder;

class ShowtimeSeeder extends Seeder
{
    public const DAYS = 7;

    public const SLOTS = ['12:00:00', '15:30:00', '19:00:00'];

    /** Harga [weekday, weekend] per tipe studio, dalam rupiah. */
    public const PRICES = [
        'regular' => [40000, 50000],
        'premiere' => [100000, 125000],
        'imax' => [60000, 75000],
    ];

    /**
     * Jadwal hari ini s.d. 6 hari ke depan, 3 slot per studio per hari,
     * diisi bergiliran oleh film yang sedang tayang.
     */
    public function run(): void
    {
        $films = Film::where('status', FilmStatus::NowPlaying)->orderBy('id')->get();
        $studios = Studio::orderBy('id')->get();

        if ($films->isEmpty()) {
            return;
        }

        $turn = 0;

        for ($day = 0; $day < self::DAYS; $day++) {
            $date = now()->startOfDay()->addDays($day)->toDateString();

            foreach ($studios as $studio) {
                /** @var StudioType $type */
                $type = $studio->type;
                [$weekday, $weekend] = self::PRICES[$type->value];

                foreach (self::SLOTS as $time) {
                    Showtime::create([
                        'film_id' => $films[$turn % $films->count()]->id,
                        'studio_id' => $studio->id,
                        'show_date' => $date,
                        'start_time' => $time,
                        'price_weekday' => $weekday,
                        'price_weekend' => $weekend,
                    ]);

                    $turn++;
                }
            }
        }
    }
}
