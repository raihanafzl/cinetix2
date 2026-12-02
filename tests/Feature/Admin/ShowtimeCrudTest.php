<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\Film;
use App\Models\Showtime;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowtimeCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'film_id' => Film::factory()->create(['duration_min' => 100])->id,
            'studio_id' => Studio::factory()->create()->id,
            'show_date' => now()->addDays(2)->toDateString(),
            'start_time' => '13:00',
            'price_weekday' => 45000,
            'price_weekend' => 55000,
        ], $overrides);
    }

    public function test_admin_bisa_menambah_jadwal(): void
    {
        $this->actingAs($this->admin)->get('/admin/showtimes/create')->assertOk();

        $data = $this->payload();

        $this->actingAs($this->admin)
            ->post('/admin/showtimes', $data)
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/showtimes')
            ->assertSessionHas('success');

        $showtime = Showtime::firstOrFail();
        $this->assertSame($data['show_date'], $showtime->show_date->toDateString());
        $this->assertSame('13:00:00', $showtime->start_time);
        $this->assertSame(45000, $showtime->price_weekday);
        $this->assertSame(55000, $showtime->price_weekend);
    }

    public function test_admin_bisa_mengubah_dan_menghapus_jadwal(): void
    {
        $showtime = Showtime::factory()->create(['show_date' => now()->addDay()->toDateString(), 'start_time' => '10:00:00']);

        $this->actingAs($this->admin)
            ->get("/admin/showtimes/{$showtime->id}/edit")
            ->assertOk()
            ->assertSee('value="10:00"', false);

        $this->actingAs($this->admin)
            ->put("/admin/showtimes/{$showtime->id}", [
                'film_id' => $showtime->film_id,
                'studio_id' => $showtime->studio_id,
                'show_date' => $showtime->show_date->toDateString(),
                'start_time' => '14:30',
                'price_weekday' => 70000,
                'price_weekend' => 80000,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/showtimes');

        $showtime->refresh();
        $this->assertSame('14:30:00', $showtime->start_time);
        $this->assertSame(70000, $showtime->price_weekday);

        $this->actingAs($this->admin)
            ->delete("/admin/showtimes/{$showtime->id}")
            ->assertRedirect('/admin/showtimes');

        $this->assertModelMissing($showtime);
    }

    public function test_daftar_jadwal_dipaginasi_dan_bisa_difilter(): void
    {
        $studio = Studio::factory()->create();
        $film = Film::factory()->create(['duration_min' => 60]);
        $date = now()->addDays(3)->toDateString();

        // 12 jadwal di tanggal yang sama (selang 2 jam, tidak bentrok) + 3 di tanggal lain.
        foreach (range(0, 11) as $i) {
            Showtime::factory()->for($studio)->for($film)->create([
                'show_date' => $date,
                'start_time' => sprintf('%02d:00:00', $i * 2),
            ]);
        }
        Showtime::factory()->count(3)->create(['show_date' => now()->addDays(5)->toDateString()]);

        $this->actingAs($this->admin)->get('/admin/showtimes')
            ->assertOk()
            ->assertViewHas('showtimes', fn ($p) => $p->total() === 15 && $p->count() === 10)
            ->assertSee('Menampilkan');

        $this->actingAs($this->admin)->get('/admin/showtimes?page=2')
            ->assertViewHas('showtimes', fn ($p) => $p->count() === 5);

        $this->actingAs($this->admin)->get("/admin/showtimes?tanggal={$date}")
            ->assertViewHas('showtimes', fn ($p) => $p->total() === 12);

        $this->actingAs($this->admin)->get("/admin/showtimes?studio={$studio->id}")
            ->assertViewHas('showtimes', fn ($p) => $p->total() === 12);
    }

    public function test_tambah_jadwal_gagal_jika_tanggal_sudah_lewat(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/showtimes', $this->payload(['show_date' => now()->subDay()->toDateString()]))
            ->assertSessionHasErrors(['show_date' => 'Tanggal tayang tidak boleh sebelum hari ini.']);

        $this->assertSame(0, Showtime::count());
    }

    public function test_tambah_jadwal_gagal_jika_input_tidak_valid(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/showtimes', $this->payload([
                'film_id' => 9999,
                'studio_id' => 9999,
                'start_time' => '25:99',
                'price_weekday' => -1,
                'price_weekend' => 'gratis',
            ]))
            ->assertSessionHasErrors(['film_id', 'studio_id', 'start_time', 'price_weekday', 'price_weekend']);

        $this->actingAs($this->admin)
            ->post('/admin/showtimes', [])
            ->assertSessionHasErrors(['film_id', 'studio_id', 'show_date', 'start_time', 'price_weekday', 'price_weekend']);

        $this->assertSame(0, Showtime::count());
    }

    public function test_jadwal_yang_sudah_dipesan_tidak_bisa_diubah_atau_dihapus(): void
    {
        $showtime = Showtime::factory()->create(['start_time' => '10:00:00']);
        Booking::factory()->for($showtime)->create();

        $this->actingAs($this->admin)
            ->from('/admin/showtimes')
            ->put("/admin/showtimes/{$showtime->id}", [
                'film_id' => $showtime->film_id,
                'studio_id' => $showtime->studio_id,
                'show_date' => $showtime->show_date->toDateString(),
                'start_time' => '16:00',
                'price_weekday' => 1,
                'price_weekend' => 1,
            ])
            ->assertSessionHas('error');

        $this->actingAs($this->admin)
            ->from('/admin/showtimes')
            ->delete("/admin/showtimes/{$showtime->id}")
            ->assertSessionHas('error');

        $this->assertSame('10:00:00', $showtime->fresh()->start_time);
        $this->assertModelExists($showtime);
    }
}
