<?php

namespace Tests\Feature\Catalog;

use App\Enums\StudioType;
use App\Models\Cinema;
use App\Models\Film;
use App\Models\Showtime;
use App\Models\Studio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Waktu dibekukan: Jumat, 4 Desember 2026 pukul 10:00.
 * 5 Des = Sabtu (weekend), 7 Des = Senin (weekday).
 */
class FilmDetailTest extends TestCase
{
    use RefreshDatabase;

    private Film $film;

    private Cinema $jakarta;

    private Cinema $bandung;

    private Studio $jktImax;

    private Studio $bdgRegular;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');

        $this->film = Film::factory()->create(['title' => 'Operasi Garuda', 'duration_min' => 120]);
        $this->jakarta = Cinema::factory()->create(['name' => 'CineTix Jakarta', 'city' => 'Jakarta']);
        $this->bandung = Cinema::factory()->create(['name' => 'CineTix Bandung', 'city' => 'Bandung']);
        $this->jktImax = Studio::factory()->for($this->jakarta)->create(['name' => 'Studio IMAX', 'type' => StudioType::Imax, 'rows' => 1, 'seats_per_row' => 1]);
        $this->bdgRegular = Studio::factory()->for($this->bandung)->create(['name' => 'Studio 1', 'type' => StudioType::Regular, 'rows' => 1, 'seats_per_row' => 1]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function schedule(Studio $studio, string $date, string $time, int $weekday = 40000, int $weekend = 50000): Showtime
    {
        return Showtime::factory()->for($this->film)->for($studio)->create([
            'show_date' => $date,
            'start_time' => $time,
            'price_weekday' => $weekday,
            'price_weekend' => $weekend,
        ]);
    }

    public function test_detail_menampilkan_info_film(): void
    {
        $this->get("/film/{$this->film->id}")
            ->assertOk()
            ->assertSee('Operasi Garuda')
            ->assertSee($this->film->synopsis)
            ->assertSee('120 menit');
    }

    public function test_jadwal_dikelompokkan_per_tanggal_dan_cabang(): void
    {
        $this->schedule($this->jktImax, '2026-12-05', '13:00:00');
        $this->schedule($this->jktImax, '2026-12-05', '19:00:00');
        $this->schedule($this->bdgRegular, '2026-12-05', '16:00:00');
        $this->schedule($this->bdgRegular, '2026-12-07', '20:00:00');

        $response = $this->get("/film/{$this->film->id}")->assertOk();

        // Pilihan tanggal hanya tanggal yang punya jadwal, default tanggal terdekat.
        $this->assertSame(['2026-12-05', '2026-12-07'], $response->viewData('dates')->map->toDateString()->all());
        $this->assertSame('2026-12-05', $response->viewData('selectedDate')->toDateString());

        // Dua cabang pada 5 Des, diurutkan nama; jam diurutkan.
        $schedule = $response->viewData('schedule');
        $this->assertSame(['CineTix Bandung', 'CineTix Jakarta'], $schedule->pluck('cinema.name')->all());
        $this->assertSame(['13:00', '19:00'], $schedule[1]['showtimes']->map(fn ($s) => $s->startsAt()->format('H:i'))->all());

        $response->assertSeeInOrder(['CineTix Bandung', '16:00', 'CineTix Jakarta', '13:00', '19:00']);

        // Memilih 7 Des hanya menampilkan Bandung 20:00.
        $this->get("/film/{$this->film->id}?tanggal=2026-12-07")
            ->assertOk()
            ->assertSee('20:00')
            ->assertDontSee('CineTix Jakarta</h3>', false)
            ->assertViewHas('selectedDate', fn ($d) => $d->toDateString() === '2026-12-07');
    }

    public function test_harga_weekend_dan_weekday(): void
    {
        $this->schedule($this->bdgRegular, '2026-12-05', '13:00:00', 40000, 55000); // Sabtu
        $this->schedule($this->bdgRegular, '2026-12-07', '13:00:00', 40000, 55000); // Senin

        $this->get("/film/{$this->film->id}?tanggal=2026-12-05")->assertSee('Rp55.000')->assertDontSee('Rp40.000');
        $this->get("/film/{$this->film->id}?tanggal=2026-12-07")->assertSee('Rp40.000')->assertDontSee('Rp55.000');
    }

    public function test_filter_cabang_dan_tipe_di_halaman_detail(): void
    {
        $this->schedule($this->jktImax, '2026-12-05', '13:00:00');
        $this->schedule($this->bdgRegular, '2026-12-06', '16:00:00');

        $byCinema = $this->get("/film/{$this->film->id}?cabang={$this->bandung->id}")->assertOk();
        $this->assertSame(['2026-12-06'], $byCinema->viewData('dates')->map->toDateString()->all());
        $this->assertSame(['CineTix Bandung'], $byCinema->viewData('schedule')->pluck('cinema.name')->all());

        $byType = $this->get("/film/{$this->film->id}?tipe=imax")->assertOk();
        $this->assertSame(['2026-12-05'], $byType->viewData('dates')->map->toDateString()->all());
        $this->assertSame(['CineTix Jakarta'], $byType->viewData('schedule')->pluck('cinema.name')->all());

        $this->get("/film/{$this->film->id}?cabang={$this->bandung->id}&tipe=imax")
            ->assertOk()
            ->assertSee('Tidak ada jadwal yang sesuai dalam 7 hari ke depan.');
    }

    public function test_tanggal_tanpa_jadwal_beralih_ke_tanggal_terdekat(): void
    {
        $this->schedule($this->jktImax, '2026-12-06', '13:00:00');

        $this->get("/film/{$this->film->id}?tanggal=2026-12-05")
            ->assertOk()
            ->assertViewHas('selectedDate', fn ($d) => $d->toDateString() === '2026-12-06');
    }

    public function test_jadwal_yang_sudah_lewat_tidak_tampil(): void
    {
        $this->schedule($this->jktImax, '2026-12-03', '19:00:00');
        $this->schedule($this->jktImax, '2026-12-04', '09:00:00');
        $this->schedule($this->jktImax, '2026-12-04', '21:00:00');

        $response = $this->get("/film/{$this->film->id}")->assertOk();

        $this->assertSame(['2026-12-04'], $response->viewData('dates')->map->toDateString()->all());
        $response->assertSee('21:00')->assertDontSee('09:00');
    }

    public function test_film_upcoming_menampilkan_pesan_segera_tayang(): void
    {
        $film = Film::factory()->upcoming()->create(['release_date' => '2026-12-25']);

        $this->get("/film/{$film->id}")
            ->assertOk()
            ->assertSee('Segera tayang mulai 25 Desember 2026');
    }

    public function test_film_tidak_ditemukan_404(): void
    {
        $this->get('/film/99999')->assertNotFound();
    }
}
