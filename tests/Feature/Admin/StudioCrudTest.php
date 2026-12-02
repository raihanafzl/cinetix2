<?php

namespace Tests\Feature\Admin;

use App\Enums\StudioType;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Cinema;
use App\Models\Showtime;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudioCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    private function payload(Cinema $cinema, array $overrides = []): array
    {
        return array_merge([
            'cinema_id' => $cinema->id,
            'name' => 'Studio Uji',
            'type' => 'imax',
            'rows' => 4,
            'seats_per_row' => 5,
        ], $overrides);
    }

    public function test_tambah_studio_membuat_kursi_otomatis(): void
    {
        $cinema = Cinema::factory()->create();

        $this->actingAs($this->admin)->get('/admin/studios/create')->assertOk();

        $this->actingAs($this->admin)
            ->post('/admin/studios', $this->payload($cinema))
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/studios')
            ->assertSessionHas('success');

        $studio = Studio::where('name', 'Studio Uji')->firstOrFail();
        $this->assertSame(StudioType::Imax, $studio->type);
        $this->assertSame(20, $studio->seats()->count());

        $this->actingAs($this->admin)->get('/admin/studios')->assertOk()->assertSee('20 kursi');
    }

    public function test_ubah_kapasitas_membuat_ulang_kursi(): void
    {
        $studio = Studio::factory()->create(['rows' => 2, 'seats_per_row' => 2]);

        $this->actingAs($this->admin)->get("/admin/studios/{$studio->id}/edit")->assertOk();

        $this->actingAs($this->admin)
            ->put("/admin/studios/{$studio->id}", $this->payload($studio->cinema, ['rows' => 3, 'seats_per_row' => 6]))
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/studios');

        $studio->refresh();
        $this->assertSame(18, $studio->seats()->count());
        $this->assertTrue($studio->seats()->where('row_label', 'C')->where('number', 6)->exists());
    }

    public function test_ubah_nama_saja_tidak_mengubah_kursi(): void
    {
        $studio = Studio::factory()->create(['rows' => 2, 'seats_per_row' => 2]);
        $seatIds = $studio->seats()->pluck('id')->all();

        $this->actingAs($this->admin)
            ->put("/admin/studios/{$studio->id}", $this->payload($studio->cinema, ['name' => 'Ganti Nama', 'rows' => 2, 'seats_per_row' => 2]))
            ->assertSessionHasNoErrors();

        $this->assertSame($seatIds, $studio->seats()->pluck('id')->all());
    }

    public function test_kapasitas_tidak_bisa_diubah_jika_ada_kursi_dipesan(): void
    {
        $showtime = Showtime::factory()->create();
        $studio = $showtime->studio;
        $booking = Booking::factory()->for($showtime)->create();
        BookingSeat::factory()->forBookingSeat($booking, $studio->seats()->first())->create();

        $this->actingAs($this->admin)
            ->from("/admin/studios/{$studio->id}/edit")
            ->put("/admin/studios/{$studio->id}", $this->payload($studio->cinema, ['rows' => 9, 'seats_per_row' => 9]))
            ->assertRedirect("/admin/studios/{$studio->id}/edit")
            ->assertSessionHas('error');

        $this->assertSame($studio->rows * $studio->seats_per_row, $studio->seats()->count());
        $this->assertNotSame(9, $studio->fresh()->rows);
    }

    public function test_tambah_studio_gagal_jika_tipe_atau_kapasitas_tidak_valid(): void
    {
        $cinema = Cinema::factory()->create();

        $this->actingAs($this->admin)
            ->post('/admin/studios', $this->payload($cinema, ['type' => '4dx', 'rows' => 0, 'seats_per_row' => 31]))
            ->assertSessionHasErrors(['type', 'rows', 'seats_per_row']);

        $this->actingAs($this->admin)
            ->post('/admin/studios', $this->payload($cinema, ['cinema_id' => 9999]))
            ->assertSessionHasErrors('cinema_id');

        $this->assertSame(0, Studio::count());
    }

    public function test_nama_studio_harus_unik_per_bioskop(): void
    {
        $studio = Studio::factory()->create(['name' => 'Studio 1']);

        $this->actingAs($this->admin)
            ->post('/admin/studios', $this->payload($studio->cinema, ['name' => 'Studio 1']))
            ->assertSessionHasErrors(['name' => 'Nama studio sudah dipakai di bioskop ini.']);

        // Nama sama di bioskop lain diperbolehkan.
        $this->actingAs($this->admin)
            ->post('/admin/studios', $this->payload(Cinema::factory()->create(), ['name' => 'Studio 1']))
            ->assertSessionHasNoErrors();
    }

    public function test_hapus_studio(): void
    {
        $studio = Studio::factory()->create();

        $this->actingAs($this->admin)
            ->delete("/admin/studios/{$studio->id}")
            ->assertRedirect('/admin/studios')
            ->assertSessionHas('success');

        $this->assertModelMissing($studio);
    }

    public function test_studio_yang_punya_jadwal_tidak_bisa_dihapus(): void
    {
        $showtime = Showtime::factory()->create();

        $this->actingAs($this->admin)
            ->from('/admin/studios')
            ->delete("/admin/studios/{$showtime->studio_id}")
            ->assertSessionHas('error');

        $this->assertModelExists($showtime->studio);
    }
}
