<?php

namespace Tests\Feature;

use App\Enums\FilmStatus;
use App\Enums\UserRole;
use App\Models\Cinema;
use App\Models\Film;
use App\Models\Showtime;
use App\Models\Studio;
use App\Models\User;
use Database\Seeders\ShowtimeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_seeder_membuat_admin_dan_dua_user(): void
    {
        $this->assertSame(3, User::count());

        $admin = User::where('email', 'admin@admin.com')->firstOrFail();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue($admin->isAdmin());

        $this->assertSame(2, User::where('role', UserRole::User)->count());
    }

    public function test_seeder_membuat_dua_bioskop_dan_empat_studio_semua_tipe(): void
    {
        $this->assertSame(2, Cinema::count());
        $this->assertSame(4, Studio::count());

        $types = Studio::pluck('type')->map->value->unique()->sort()->values()->all();
        $this->assertSame(['imax', 'premiere', 'regular'], $types);
    }

    public function test_jumlah_kursi_tiap_studio_sama_dengan_rows_kali_seats_per_row(): void
    {
        foreach (Studio::withCount('seats')->get() as $studio) {
            $this->assertSame($studio->rows * $studio->seats_per_row, $studio->seats_count, $studio->name);
        }
    }

    public function test_seeder_membuat_lima_film_tayang_dan_tiga_segera_tayang(): void
    {
        $this->assertSame(8, Film::count());
        $this->assertSame(5, Film::where('status', FilmStatus::NowPlaying)->count());
        $this->assertSame(3, Film::where('status', FilmStatus::Upcoming)->count());
    }

    public function test_jadwal_mencakup_tujuh_hari_ke_depan_hanya_untuk_film_tayang(): void
    {
        $dates = Showtime::query()->distinct()->orderBy('show_date')->pluck('show_date')
            ->map(fn ($d) => $d->toDateString())->all();

        $expected = collect(range(0, 6))->map(fn ($i) => now()->addDays($i)->toDateString())->all();
        $this->assertSame($expected, $dates);

        $this->assertSame(4 * count(ShowtimeSeeder::SLOTS) * 7, Showtime::count());

        $this->assertFalse(
            Showtime::whereHas('film', fn ($q) => $q->where('status', FilmStatus::Upcoming))->exists(),
            'Film upcoming tidak boleh punya jadwal.'
        );
    }

    public function test_harga_jadwal_sesuai_tipe_studio(): void
    {
        $showtime = Showtime::whereHas('studio', fn ($q) => $q->where('type', 'imax'))->firstOrFail();

        $this->assertSame(60000, $showtime->price_weekday);
        $this->assertSame(75000, $showtime->price_weekend);
    }
}
