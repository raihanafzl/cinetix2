<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Carbon;

class CheckoutPageTest extends BookingTestCase
{
    private function heldBooking(?User $user = null): Booking
    {
        $user ??= User::factory()->create();
        $this->book($user, $this->seatIds('B2', 'A1'))->assertSessionMissing('error');

        return Booking::where('user_id', $user->id)->sole();
    }

    public function test_checkout_menampilkan_ringkasan_lengkap(): void
    {
        $booking = $this->heldBooking();
        $studio = $this->studio->load('cinema');

        $this->actingAs($booking->user)
            ->get(route('checkout.show', $booking))
            ->assertOk()
            ->assertSee('Ringkasan Pemesanan')
            ->assertSee($booking->booking_code)
            ->assertSee('Film Uji')
            ->assertSee($studio->cinema->name)
            ->assertSee($studio->name)
            ->assertSee('Sabtu, 5 Desember 2026')
            ->assertSee('19:00–20:40')
            ->assertSee('A1, B2')
            ->assertSee('2 × Rp50.000')
            ->assertSee('Rp100.000');
    }

    public function test_countdown_mengikuti_expires_at(): void
    {
        $booking = $this->heldBooking(); // expires_at = 10:10:00

        Carbon::setTestNow('2026-12-04 10:03:30');

        $this->actingAs($booking->user)
            ->get(route('checkout.show', $booking))
            ->assertOk()
            ->assertSee('sebelum 10:10')
            ->assertSee('06:30')
            ->assertSee((string) $booking->expires_at->getTimestampMs());
    }

    public function test_redirect_setelah_lanjut_menuju_checkout(): void
    {
        $user = User::factory()->create();

        $response = $this->book($user, $this->seatIds('C3'));

        $response->assertRedirect(route('checkout.show', Booking::sole()));
    }

    public function test_user_lain_mendapat_403_dan_tamu_diarahkan_ke_login(): void
    {
        $booking = $this->heldBooking();

        $this->actingAs(User::factory()->create())
            ->get(route('checkout.show', $booking))
            ->assertForbidden();

        auth()->logout();

        $this->get(route('checkout.show', $booking))->assertRedirect('/login');
    }

    public function test_booking_lewat_waktu_langsung_expired_saat_checkout_dibuka(): void
    {
        $booking = $this->heldBooking();

        Carbon::setTestNow('2026-12-04 10:10:01');

        $this->actingAs($booking->user)
            ->get(route('checkout.show', $booking))
            ->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHas('error', 'Batas waktu pembayaran sudah lewat. Kursi telah dilepas.');

        $booking->refresh();
        $this->assertSame(BookingStatus::Expired, $booking->status);
        $this->assertSame(0, $booking->bookingSeats()->count());
    }

    public function test_booking_paid_diarahkan_ke_detail_pesanan(): void
    {
        $booking = $this->existingBooking(BookingStatus::Paid, ['A4'], now()->subMinute());

        $this->actingAs($booking->user)
            ->get(route('checkout.show', $booking))
            ->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHas('success', 'Pemesanan ini sudah dibayar.');

        $this->assertSame(BookingStatus::Paid, $booking->fresh()->status);
        $this->assertSame(1, $booking->bookingSeats()->count());
    }

    public function test_detail_pesanan_pending_menautkan_ke_checkout(): void
    {
        $booking = $this->heldBooking();

        $this->actingAs($booking->user)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee(route('checkout.show', $booking), false);
    }
}
