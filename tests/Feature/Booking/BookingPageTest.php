<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;

class BookingPageTest extends BookingTestCase
{
    public function test_pemilik_bisa_melihat_detail_pemesanan(): void
    {
        $user = User::factory()->create();
        $this->book($user, $this->seatIds('B1', 'A2'));
        $booking = Booking::sole();

        $this->actingAs($user)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee($booking->booking_code)
            ->assertSee('Menunggu Pembayaran')
            ->assertSee('A2, B1')
            ->assertSee('Rp100.000')
            ->assertSee('10:10')
            ->assertSee('10:00'); // sisa waktu mm:ss saat halaman dibuka
    }

    public function test_user_lain_tidak_bisa_melihat_pemesanan(): void
    {
        $this->book(User::factory()->create(), $this->seatIds('A1'));

        $this->actingAs(User::factory()->create())
            ->get(route('bookings.show', Booking::sole()))
            ->assertForbidden();
    }

    public function test_pemesanan_kedaluwarsa_menampilkan_ajakan_pesan_ulang(): void
    {
        $booking = $this->existingBooking(BookingStatus::Pending, ['A1'], now()->subMinute());

        $this->actingAs($booking->user)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Batas waktu pembayaran sudah lewat');
    }
}
