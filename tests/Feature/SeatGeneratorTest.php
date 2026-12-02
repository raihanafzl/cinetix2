<?php

namespace Tests\Feature;

use App\Models\Seat;
use App\Models\Studio;
use App\Services\SeatGenerator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeatGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_membuat_studio_otomatis_membuat_kursi(): void
    {
        $studio = Studio::factory()->create(['rows' => 3, 'seats_per_row' => 4]);

        $this->assertSame(12, $studio->seats()->count());

        $codes = $studio->seats()->orderBy('row_label')->orderBy('number')->get()->map->code->all();
        $this->assertSame(['A1', 'A2', 'A3', 'A4', 'B1', 'B2', 'B3', 'B4', 'C1', 'C2', 'C3', 'C4'], $codes);
    }

    public function test_label_baris_lanjut_ke_dua_huruf_setelah_z(): void
    {
        $generator = new SeatGenerator;

        $this->assertSame('A', $generator->rowLabel(1));
        $this->assertSame('Z', $generator->rowLabel(26));
        $this->assertSame('AA', $generator->rowLabel(27));
    }

    public function test_studio_tanpa_baris_tidak_membuat_kursi(): void
    {
        $studio = Studio::factory()->create(['rows' => 0, 'seats_per_row' => 10]);

        $this->assertSame(0, $studio->seats()->count());
    }

    public function test_kursi_ganda_di_studio_yang_sama_ditolak(): void
    {
        $studio = Studio::factory()->create(['rows' => 1, 'seats_per_row' => 1]);

        $this->expectException(UniqueConstraintViolationException::class);

        Seat::create(['studio_id' => $studio->id, 'row_label' => 'A', 'number' => 1]);
    }
}
