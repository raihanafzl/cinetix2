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
 */
class CatalogFilterTest extends TestCase
{
    use RefreshDatabase;

    private Cinema $jakarta;

    private Cinema $bandung;

    private Studio $jktRegular;

    private Studio $jktImax;

    private Studio $bdgRegular;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');

        $this->jakarta = Cinema::factory()->create(['name' => 'CineTix Jakarta', 'city' => 'Jakarta']);
        $this->bandung = Cinema::factory()->create(['name' => 'CineTix Bandung', 'city' => 'Bandung']);
        $this->jktRegular = Studio::factory()->for($this->jakarta)->create(['type' => StudioType::Regular, 'rows' => 1, 'seats_per_row' => 1]);
        $this->jktImax = Studio::factory()->for($this->jakarta)->create(['type' => StudioType::Imax, 'rows' => 1, 'seats_per_row' => 1]);
        $this->bdgRegular = Studio::factory()->for($this->bandung)->create(['type' => StudioType::Regular, 'rows' => 1, 'seats_per_row' => 1]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function film(string $title, bool $upcoming = false): Film
    {
        $factory = Film::factory();

        return ($upcoming ? $factory->upcoming() : $factory)->create(['title' => $title]);
    }

    private function schedule(Film $film, Studio $studio, string $date = '2026-12-05', string $time = '19:00:00'): Showtime
    {
        return Showtime::factory()->for($film)->for($studio)->create(['show_date' => $date, 'start_time' => $time]);
    }

    /** @return array<int, string> judul film yang tampil */
    private function titles(string $uri): array
    {
        $response = $this->get($uri)->assertOk();

        return $response->viewData('films')->pluck('title')->all();
    }

    public function test_tab_now_playing_hanya_menampilkan_film_sedang_tayang(): void
    {
        $this->schedule($this->film('Sedang Tayang A'), $this->jktRegular);
        $this->film('Segera Tayang B', upcoming: true);

        $this->assertSame(['Sedang Tayang A'], $this->titles('/'));
        $this->get('/')->assertSee('Sedang Tayang')->assertSee('Segera Tayang');
    }

    public function test_tab_upcoming_hanya_menampilkan_film_segera_tayang(): void
    {
        $this->schedule($this->film('Sedang Tayang A'), $this->jktRegular);
        $this->film('Segera Tayang B', upcoming: true);

        $this->assertSame(['Segera Tayang B'], $this->titles('/?tab=upcoming'));
    }

    public function test_film_now_playing_tanpa_jadwal_mendatang_tidak_tampil(): void
    {
        $this->film('Tanpa Jadwal');

        $this->assertSame([], $this->titles('/'));
        $this->get('/')->assertSee('Film tidak ditemukan.');
    }

    public function test_pencarian_judul_tidak_peka_huruf_besar_kecil(): void
    {
        $this->schedule($this->film('Mudik Kacau'), $this->jktRegular);
        $this->schedule($this->film('Rumah Nomor 13'), $this->jktRegular, time: '13:00:00');
        $this->film('Mudik Lagi', upcoming: true);

        $this->assertSame(['Mudik Kacau'], $this->titles('/?q=mudik'));
        $this->assertSame(['Mudik Lagi'], $this->titles('/?tab=upcoming&q=MUDIK'));
    }

    public function test_pencarian_tanpa_hasil_menampilkan_pesan(): void
    {
        $this->schedule($this->film('Mudik Kacau'), $this->jktRegular);

        $this->get('/?q=tidakada')
            ->assertOk()
            ->assertSee('Film tidak ditemukan.');
    }

    public function test_filter_cabang(): void
    {
        $this->schedule($this->film('Di Jakarta'), $this->jktRegular);
        $this->schedule($this->film('Di Bandung'), $this->bdgRegular);

        $this->assertSame(['Di Jakarta'], $this->titles("/?cabang={$this->jakarta->id}"));
        $this->assertSame(['Di Bandung'], $this->titles("/?cabang={$this->bandung->id}"));
    }

    public function test_filter_tanggal(): void
    {
        $this->schedule($this->film('Sabtu'), $this->jktRegular, '2026-12-05');
        $this->schedule($this->film('Senin'), $this->jktRegular, '2026-12-07');

        $this->assertSame(['Sabtu'], $this->titles('/?tanggal=2026-12-05'));
        $this->assertSame(['Senin'], $this->titles('/?tanggal=2026-12-07'));
        $this->assertSame([], $this->titles('/?tanggal=2026-12-06'));
    }

    public function test_filter_tipe_studio(): void
    {
        $this->schedule($this->film('Film Imax'), $this->jktImax);
        $this->schedule($this->film('Film Reguler'), $this->jktRegular);

        $this->assertSame(['Film Imax'], $this->titles('/?tipe=imax'));
        $this->assertSame(['Film Reguler'], $this->titles('/?tipe=regular'));
        $this->assertSame([], $this->titles('/?tipe=premiere'));
    }

    public function test_gabungan_filter_harus_cocok_pada_jadwal_yang_sama(): void
    {
        // IMAX hanya di Jakarta (Sabtu); di Bandung hanya Reguler (Minggu).
        $film = $this->film('Campuran');
        $this->schedule($film, $this->jktImax, '2026-12-05');
        $this->schedule($film, $this->bdgRegular, '2026-12-06');

        $this->assertSame(['Campuran'], $this->titles("/?cabang={$this->jakarta->id}&tipe=imax"));
        $this->assertSame([], $this->titles("/?cabang={$this->bandung->id}&tipe=imax"));
        $this->assertSame([], $this->titles("/?cabang={$this->bandung->id}&tanggal=2026-12-05"));
        $this->assertSame(['Campuran'], $this->titles("/?cabang={$this->bandung->id}&tanggal=2026-12-06&tipe=regular"));
    }

    public function test_jadwal_yang_sudah_lewat_diabaikan(): void
    {
        $this->schedule($this->film('Kemarin'), $this->jktRegular, '2026-12-03');
        $this->schedule($this->film('Pagi Ini Sudah Lewat'), $this->jktRegular, '2026-12-04', '09:00:00');
        $this->schedule($this->film('Nanti Siang'), $this->jktRegular, '2026-12-04', '13:00:00');

        $this->assertSame(['Nanti Siang'], $this->titles('/'));
        $this->assertSame(['Nanti Siang'], $this->titles('/?tanggal=2026-12-04'));
    }

    public function test_jadwal_di_luar_tujuh_hari_tidak_dihitung(): void
    {
        $this->schedule($this->film('Jauh'), $this->jktRegular, '2026-12-20');

        $this->assertSame([], $this->titles('/'));
    }

    public function test_nilai_filter_tidak_valid_diabaikan(): void
    {
        $this->schedule($this->film('Aman'), $this->jktRegular);

        foreach ([
            '/?tipe=4dx',
            '/?tanggal=bukan-tanggal',
            '/?tanggal=2026-02-30',
            '/?tanggal=2026-11-01',
            '/?cabang=abc',
            '/?cabang=-1',
            '/?tab=lainnya',
            '/?q[]=array',
        ] as $uri) {
            $this->assertSame(['Aman'], $this->titles($uri), $uri);
        }
    }

    public function test_filter_jadwal_diabaikan_di_tab_upcoming(): void
    {
        $this->film('Segera', upcoming: true);

        $this->assertSame(['Segera'], $this->titles("/?tab=upcoming&cabang={$this->jakarta->id}&tipe=imax"));
        $this->get('/?tab=upcoming')->assertDontSee('name="cabang"', false);
    }

    public function test_pagination_membawa_query_string_filter(): void
    {
        foreach (range(1, 14) as $i) {
            $this->schedule($this->film(sprintf('Film %02d', $i)), $this->jktImax, '2026-12-05', sprintf('%02d:00:00', $i + 5));
        }

        $response = $this->get('/?tipe=imax')->assertOk();
        $films = $response->viewData('films');

        $this->assertSame(14, $films->total());
        $this->assertSame(12, $films->count());
        $this->assertStringContainsString('tipe=imax', $films->nextPageUrl());

        $this->assertSame(['Film 13', 'Film 14'], $this->titles('/?tipe=imax&page=2'));
    }

    public function test_kartu_film_membawa_filter_ke_halaman_detail(): void
    {
        $film = $this->film('Bawa Filter');
        $this->schedule($film, $this->jktImax);

        $this->get("/?cabang={$this->jakarta->id}&tipe=imax&q=Bawa")
            ->assertSee(e(route('films.show', ['film' => $film, 'cabang' => $this->jakarta->id, 'tipe' => 'imax'])), false);
    }
}
