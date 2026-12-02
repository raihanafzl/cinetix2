<?php

namespace Tests\Feature\Admin;

use App\Exceptions\BusinessRuleException;
use App\Models\Film;
use App\Models\Showtime;
use App\Models\Studio;
use App\Models\User;
use App\Services\ShowtimeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Film berdurasi 120 menit + jeda 15 menit:
 * tayangan 19:00 memakai studio 19:00–21:15.
 */
class ShowtimeConflictTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Studio $studio;

    private Film $film;

    private string $date;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->studio = Studio::factory()->create();
        $this->film = Film::factory()->create(['duration_min' => 120]);
        $this->date = now()->addDays(2)->toDateString();
    }

    private function existing(string $time, ?string $date = null): Showtime
    {
        return Showtime::factory()->for($this->studio)->for($this->film)->create([
            'show_date' => $date ?? $this->date,
            'start_time' => $time.':00',
        ]);
    }

    private function submit(string $time, array $overrides = [])
    {
        return $this->actingAs($this->admin)->post('/admin/showtimes', array_merge([
            'film_id' => $this->film->id,
            'studio_id' => $this->studio->id,
            'show_date' => $this->date,
            'start_time' => $time,
            'price_weekday' => 40000,
            'price_weekend' => 50000,
        ], $overrides));
    }

    public function test_jadwal_yang_tumpang_tindih_di_studio_sama_ditolak(): void
    {
        $this->existing('19:00');

        $this->submit('20:00')->assertSessionHasErrors('start_time');
        $this->submit('17:30')->assertSessionHasErrors('start_time'); // 17:30–19:45 menabrak 19:00
        $this->submit('19:00')->assertSessionHasErrors('start_time');

        $this->assertSame(1, Showtime::count());
    }

    public function test_pesan_bentrok_menyebut_film_dan_jam(): void
    {
        $this->existing('19:00');

        $this->submit('20:00')->assertSessionHasErrors([
            'start_time' => "Jadwal bentrok dengan \"{$this->film->title}\" pada ".now()->addDays(2)->format('d/m/Y').' pukul 19:00–21:15 (termasuk jeda 15 menit) di studio yang sama.',
        ]);
    }

    public function test_jadwal_yang_mulai_saat_jeda_bersih_bersih_ditolak(): void
    {
        $this->existing('19:00');

        // Film selesai 21:00, jeda sampai 21:15.
        $this->submit('21:10')->assertSessionHasErrors('start_time');
    }

    public function test_jadwal_yang_mulai_tepat_setelah_jeda_diterima(): void
    {
        $this->existing('19:00');

        $this->submit('21:15')->assertSessionHasNoErrors();

        // Jadwal yang selesai (termasuk jeda) tepat saat tayangan lain mulai juga boleh: 16:45–19:00.
        $this->submit('16:45')->assertSessionHasNoErrors();

        $this->assertSame(3, Showtime::count());
    }

    public function test_jam_sama_di_studio_lain_diterima(): void
    {
        $this->existing('19:00');

        $this->submit('19:00', ['studio_id' => Studio::factory()->create()->id])->assertSessionHasNoErrors();

        $this->assertSame(2, Showtime::count());
    }

    public function test_tayangan_lewat_tengah_malam_bentrok_dengan_jadwal_hari_berikutnya(): void
    {
        // 23:00 + 120 + 15 menit = sampai 01:15 hari berikutnya.
        $this->existing('23:00');
        $nextDay = now()->addDays(3)->toDateString();

        $this->submit('00:30', ['show_date' => $nextDay])->assertSessionHasErrors('start_time');
        $this->submit('01:15', ['show_date' => $nextDay])->assertSessionHasNoErrors();
    }

    public function test_jadwal_baru_larut_malam_bentrok_dengan_jadwal_pagi_berikutnya(): void
    {
        $nextDay = now()->addDays(3)->toDateString();
        $this->existing('00:30', $nextDay);

        // 23:00 + 135 menit = 01:15 hari berikutnya, menabrak 00:30.
        $this->submit('23:00')->assertSessionHasErrors('start_time');
    }

    public function test_edit_jadwal_tidak_bentrok_dengan_dirinya_sendiri(): void
    {
        $showtime = $this->existing('19:00');

        $this->actingAs($this->admin)
            ->put("/admin/showtimes/{$showtime->id}", [
                'film_id' => $this->film->id,
                'studio_id' => $this->studio->id,
                'show_date' => $this->date,
                'start_time' => '19:30',
                'price_weekday' => 40000,
                'price_weekend' => 50000,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('19:30:00', $showtime->fresh()->start_time);
    }

    public function test_edit_jadwal_yang_dipindah_ke_waktu_bentrok_ditolak(): void
    {
        $this->existing('19:00');
        $other = $this->existing('10:00');

        $this->actingAs($this->admin)
            ->put("/admin/showtimes/{$other->id}", [
                'film_id' => $this->film->id,
                'studio_id' => $this->studio->id,
                'show_date' => $this->date,
                'start_time' => '18:00',
                'price_weekday' => 40000,
                'price_weekend' => 50000,
            ])
            ->assertSessionHasErrors('start_time');

        $this->assertSame('10:00:00', $other->fresh()->start_time);
    }

    public function test_service_menolak_bentrok_walau_validasi_request_dilewati(): void
    {
        $this->existing('19:00');

        $this->expectException(BusinessRuleException::class);

        app(ShowtimeService::class)->create([
            'film_id' => $this->film->id,
            'studio_id' => $this->studio->id,
            'show_date' => $this->date,
            'start_time' => '20:00:00',
            'price_weekday' => 40000,
            'price_weekend' => 50000,
        ]);
    }
}
