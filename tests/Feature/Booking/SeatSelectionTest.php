<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Models\Showtime;
use App\Models\User;

class SeatSelectionTest extends BookingTestCase
{
    private function statusOf(string $html, string $code): ?string
    {
        return preg_match('/data-seat="'.$code.'"\s+data-status="(\w+)"/', $html, $m) ? $m[1] : null;
    }

    public function test_denah_kursi_tampil_lengkap(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->get(route('seats.show', $this->showtime))
            ->assertOk()
            ->assertSee('LAYAR')
            ->assertSee('Film Uji')
            ->assertSee('Rp50.000')
            ->assertSee('harga weekend')
            ->assertSeeInOrder(['Tersedia', 'Terisi', 'Dipilih']);

        $rows = $response->viewData('rows');
        $this->assertSame(['A', 'B', 'C'], $rows->keys()->all());
        $this->assertSame(12, $rows->flatten(1)->count());
        $this->assertSame([1, 2, 3, 4], $rows['A']->map(fn ($i) => $i['seat']->number)->all());
    }

    public function test_status_kursi_tersedia_dan_terisi(): void
    {
        $this->existingBooking(BookingStatus::Paid, ['A1'], now()->subHour());
        $this->existingBooking(BookingStatus::Pending, ['A2'], now()->addMinutes(3));
        $this->existingBooking(BookingStatus::Pending, ['A3'], now()->subMinute()); // kedaluwarsa

        $html = $this->actingAs(User::factory()->create())
            ->get(route('seats.show', $this->showtime))
            ->assertOk()
            ->getContent();

        $this->assertSame('terisi', $this->statusOf($html, 'A1'));
        $this->assertSame('terisi', $this->statusOf($html, 'A2'));
        $this->assertSame('tersedia', $this->statusOf($html, 'A3'));
        $this->assertSame('tersedia', $this->statusOf($html, 'A4'));
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('seats.show', $this->showtime))->assertRedirect('/login');
    }

    public function test_jadwal_yang_sudah_mulai_tidak_bisa_dibuka(): void
    {
        $started = Showtime::factory()->for($this->studio)->for($this->showtime->film)->create([
            'show_date' => '2026-12-04',
            'start_time' => '09:00:00',
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('seats.show', $started))
            ->assertNotFound();
    }

    public function test_halaman_detail_film_menautkan_ke_pilih_kursi(): void
    {
        $this->get(route('films.show', $this->showtime->film))
            ->assertOk()
            ->assertSee(route('seats.show', $this->showtime), false);
    }
}
