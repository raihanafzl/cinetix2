<?php

namespace Tests\Feature\Admin;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use App\Services\TicketValidation;
use Tests\Feature\Booking\BookingTestCase;

/** Waktu dibekukan Jumat 4 Des 2026 10:00 (lihat BookingTestCase). */
class TicketValidationTest extends BookingTestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    /** Jadwal default dipindah ke hari ini 19:00 supaya tiketnya sah. */
    private function paidToday(array $seats = ['A1']): Booking
    {
        $this->showtime->update(['show_date' => '2026-12-04']);

        return $this->existingBooking(BookingStatus::Paid, $seats);
    }

    private function check(string $code)
    {
        return $this->actingAs($this->admin)->get(route('admin.tickets.index', ['kode' => $code]));
    }

    public function test_halaman_validasi_tampil_tanpa_hasil(): void
    {
        $this->actingAs($this->admin)->get(route('admin.tickets.index'))
            ->assertOk()
            ->assertSee('Validasi Tiket')
            ->assertDontSee('data-status', false);
    }

    public function test_tiket_sah_lalu_check_in_lalu_sudah_digunakan(): void
    {
        $booking = $this->paidToday(['B1', 'A2']);

        $this->check($booking->booking_code)
            ->assertOk()
            ->assertSee('data-status="'.TicketValidation::VALID.'"', false)
            ->assertSee('Tiket sah dan belum digunakan.')
            ->assertSee($booking->user->name)
            ->assertSee('A2, B1')
            ->assertSee('Tandai Masuk');

        $this->actingAs($this->admin)
            ->post(route('admin.tickets.checkin', $booking))
            ->assertRedirect(route('admin.tickets.index', ['kode' => $booking->booking_code]))
            ->assertSessionHas('success');

        $this->assertNotNull($booking->fresh()->checked_in_at);

        $this->check($booking->booking_code)
            ->assertSee('data-status="'.TicketValidation::USED.'"', false)
            ->assertSee('SUDAH DIGUNAKAN')
            ->assertDontSee('Tandai Masuk');
    }

    public function test_kode_huruf_kecil_dan_berspasi_tetap_dikenali(): void
    {
        $booking = $this->paidToday();

        $this->check('  '.strtolower($booking->booking_code).' ')
            ->assertSee('data-status="'.TicketValidation::VALID.'"', false);
    }

    public function test_kode_tidak_ditemukan(): void
    {
        $this->check('CTX-TIDAKADA')
            ->assertOk()
            ->assertSee('data-status="'.TicketValidation::NOT_FOUND.'"', false)
            ->assertSee('Tidak ada pemesanan dengan kode CTX-TIDAKADA.')
            ->assertDontSee('Tandai Masuk');
    }

    public function test_booking_belum_lunas_ditolak(): void
    {
        $this->showtime->update(['show_date' => '2026-12-04']);

        foreach ([BookingStatus::Pending, BookingStatus::Expired, BookingStatus::Cancelled] as $i => $status) {
            $booking = $this->existingBooking($status, ['C'.($i + 1)]);

            $this->check($booking->booking_code)
                ->assertSee('data-status="'.TicketValidation::UNPAID.'"', false)
                ->assertDontSee('Tandai Masuk');
        }
    }

    public function test_tiket_untuk_hari_lain_ditolak(): void
    {
        // Jadwal default: Sabtu 5 Des (besok).
        $booking = $this->existingBooking(BookingStatus::Paid, ['A1']);

        $this->check($booking->booking_code)
            ->assertSee('data-status="'.TicketValidation::NOT_TODAY.'"', false)
            ->assertSee('BELUM HARI TAYANG')
            ->assertDontSee('Tandai Masuk');
    }

    public function test_jadwal_yang_sudah_selesai_ditolak(): void
    {
        // Hari ini 08:00 + 100 menit = selesai 09:40, sekarang 10:00.
        $this->showtime->update(['show_date' => '2026-12-04', 'start_time' => '08:00:00']);
        $booking = $this->existingBooking(BookingStatus::Paid, ['A1']);

        $this->check($booking->booking_code)
            ->assertSee('data-status="'.TicketValidation::ENDED.'"', false)
            ->assertDontSee('Tandai Masuk');
    }

    public function test_check_in_kedua_ditolak(): void
    {
        $booking = $this->paidToday();
        $booking->update(['checked_in_at' => now()->subMinutes(5)]);
        $first = $booking->fresh()->checked_in_at;

        $this->actingAs($this->admin)
            ->from(route('admin.tickets.index', ['kode' => $booking->booking_code]))
            ->post(route('admin.tickets.checkin', $booking))
            ->assertRedirect(route('admin.tickets.index', ['kode' => $booking->booking_code]))
            ->assertSessionHas('error');

        $this->assertTrue($first->equalTo($booking->fresh()->checked_in_at));
    }

    public function test_check_in_tiket_tidak_sah_ditolak(): void
    {
        $booking = $this->existingBooking(BookingStatus::Paid, ['A1']); // besok

        $this->actingAs($this->admin)
            ->from(route('admin.tickets.index'))
            ->post(route('admin.tickets.checkin', $booking))
            ->assertSessionHas('error');

        $this->assertNull($booking->fresh()->checked_in_at);
    }

    public function test_kode_kosong_menghasilkan_error_validasi(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.tickets.index'))
            ->get(route('admin.tickets.index', ['kode' => '']))
            ->assertSessionHasErrors(['kode' => 'Masukkan kode booking.']);
    }

    public function test_user_biasa_tidak_bisa_memvalidasi_tiket(): void
    {
        $booking = $this->paidToday();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.tickets.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.tickets.checkin', $booking))->assertForbidden();

        $this->assertNull($booking->fresh()->checked_in_at);
    }
}
