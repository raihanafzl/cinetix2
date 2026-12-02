<?php

namespace Tests\Feature\Admin;

use App\Enums\FilmStatus;
use App\Models\Film;
use App\Models\Showtime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FilmCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = User::factory()->admin()->create();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Film Uji',
            'synopsis' => 'Sinopsis film uji.',
            'duration_min' => 120,
            'genre' => 'Drama',
            'rating' => '13+',
            'release_date' => '2026-12-01',
            'status' => 'now_playing',
            'poster' => UploadedFile::fake()->image('poster.jpg', 300, 450),
        ], $overrides);
    }

    public function test_daftar_film_tampil_dengan_pagination_dan_pencarian(): void
    {
        Film::factory()->count(12)->create();
        Film::factory()->create(['title' => 'Judul Unik Sekali']);

        $this->actingAs($this->admin)->get('/admin/films')
            ->assertOk()
            ->assertSee('Kelola Film');

        $this->actingAs($this->admin)->get('/admin/films?page=2')
            ->assertOk()
            ->assertViewHas('films', fn ($p) => $p->count() === 3 && $p->currentPage() === 2);

        $this->actingAs($this->admin)->get('/admin/films?q=Unik')
            ->assertOk()
            ->assertViewHas('films', fn ($p) => $p->total() === 1);
    }

    public function test_admin_bisa_menambah_film_dengan_poster(): void
    {
        $this->actingAs($this->admin)->get('/admin/films/create')->assertOk();

        $this->actingAs($this->admin)
            ->post('/admin/films', $this->payload())
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/films')
            ->assertSessionHas('success');

        $film = Film::where('title', 'Film Uji')->firstOrFail();
        $this->assertSame(FilmStatus::NowPlaying, $film->status);
        $this->assertNotNull($film->poster);
        Storage::disk('public')->assertExists($film->poster);
        $this->assertStringContainsString('/storage/posters/', $film->poster_url);
    }

    public function test_mengganti_poster_menghapus_poster_lama(): void
    {
        $this->actingAs($this->admin)->post('/admin/films', $this->payload());
        $film = Film::firstOrFail();
        $oldPoster = $film->poster;

        $this->actingAs($this->admin)
            ->put("/admin/films/{$film->id}", $this->payload([
                'title' => 'Film Uji Diubah',
                'poster' => UploadedFile::fake()->image('baru.png'),
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/films');

        $film->refresh();
        $this->assertSame('Film Uji Diubah', $film->title);
        $this->assertNotSame($oldPoster, $film->poster);
        Storage::disk('public')->assertMissing($oldPoster);
        Storage::disk('public')->assertExists($film->poster);
    }

    public function test_ubah_film_tanpa_poster_mempertahankan_poster_lama(): void
    {
        $this->actingAs($this->admin)->post('/admin/films', $this->payload());
        $film = Film::firstOrFail();
        $poster = $film->poster;

        $this->actingAs($this->admin)->get("/admin/films/{$film->id}/edit")->assertOk();

        $this->actingAs($this->admin)
            ->put("/admin/films/{$film->id}", $this->payload(['poster' => null, 'duration_min' => 99]))
            ->assertSessionHasNoErrors();

        $film->refresh();
        $this->assertSame(99, $film->duration_min);
        $this->assertSame($poster, $film->poster);
        Storage::disk('public')->assertExists($poster);
    }

    public function test_admin_bisa_menghapus_film_beserta_posternya(): void
    {
        $this->actingAs($this->admin)->post('/admin/films', $this->payload());
        $film = Film::firstOrFail();

        $this->actingAs($this->admin)
            ->delete("/admin/films/{$film->id}")
            ->assertRedirect('/admin/films')
            ->assertSessionHas('success');

        $this->assertModelMissing($film);
        Storage::disk('public')->assertMissing($film->poster);
    }

    public function test_tambah_film_gagal_jika_field_wajib_kosong(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/films', [])
            ->assertSessionHasErrors(['title', 'synopsis', 'duration_min', 'genre', 'rating', 'release_date', 'status', 'poster']);

        $this->assertSame(0, Film::count());
    }

    public function test_tambah_film_gagal_jika_poster_bukan_gambar_atau_terlalu_besar(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/films', $this->payload(['poster' => UploadedFile::fake()->create('virus.pdf', 100, 'application/pdf')]))
            ->assertSessionHasErrors('poster');

        $this->actingAs($this->admin)
            ->post('/admin/films', $this->payload(['poster' => UploadedFile::fake()->image('besar.jpg')->size(3000)]))
            ->assertSessionHasErrors('poster');

        $this->assertSame(0, Film::count());
    }

    public function test_tambah_film_gagal_jika_status_atau_durasi_tidak_valid(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/films', $this->payload(['status' => 'tayang', 'duration_min' => 0]))
            ->assertSessionHasErrors(['status', 'duration_min']);
    }

    public function test_film_yang_punya_jadwal_tidak_bisa_dihapus(): void
    {
        $showtime = Showtime::factory()->create();

        $this->actingAs($this->admin)
            ->from('/admin/films')
            ->delete("/admin/films/{$showtime->film_id}")
            ->assertRedirect('/admin/films')
            ->assertSessionHas('error');

        $this->assertModelExists($showtime->film);
    }
}
