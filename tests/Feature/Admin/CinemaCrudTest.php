<?php

namespace Tests\Feature\Admin;

use App\Models\Cinema;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CinemaCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_crud_bioskop(): void
    {
        $this->actingAs($this->admin)->get('/admin/cinemas')->assertOk();
        $this->actingAs($this->admin)->get('/admin/cinemas/create')->assertOk();

        $this->actingAs($this->admin)
            ->post('/admin/cinemas', ['name' => 'CineTix Uji', 'city' => 'Surabaya', 'address' => 'Jl. Uji 1'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/cinemas');

        $cinema = Cinema::where('name', 'CineTix Uji')->firstOrFail();

        $this->actingAs($this->admin)->get("/admin/cinemas/{$cinema->id}/edit")->assertOk();

        $this->actingAs($this->admin)
            ->put("/admin/cinemas/{$cinema->id}", ['name' => 'CineTix Baru', 'city' => 'Malang', 'address' => 'Jl. Baru 2'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/cinemas');

        $this->assertSame('Malang', $cinema->fresh()->city);

        $this->actingAs($this->admin)
            ->delete("/admin/cinemas/{$cinema->id}")
            ->assertRedirect('/admin/cinemas')
            ->assertSessionHas('success');

        $this->assertModelMissing($cinema);
    }

    public function test_hapus_bioskop_ikut_menghapus_studio_dan_kursi_tanpa_jadwal(): void
    {
        $studio = Studio::factory()->create();

        $this->actingAs($this->admin)->delete("/admin/cinemas/{$studio->cinema_id}");

        $this->assertModelMissing($studio);
        $this->assertSame(0, Seat::count());
    }

    public function test_tambah_bioskop_gagal_jika_field_kosong(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/cinemas', [])
            ->assertSessionHasErrors(['name', 'city', 'address']);

        $this->assertSame(0, Cinema::count());
    }

    public function test_bioskop_dengan_studio_berjadwal_tidak_bisa_dihapus(): void
    {
        $showtime = Showtime::factory()->create();
        $cinema = $showtime->studio->cinema;

        $this->actingAs($this->admin)
            ->from('/admin/cinemas')
            ->delete("/admin/cinemas/{$cinema->id}")
            ->assertRedirect('/admin/cinemas')
            ->assertSessionHas('error');

        $this->assertModelExists($cinema);
    }
}
