<?php

namespace Tests\Feature\Payment;

use App\Enums\BookingStatus;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Carbon;

class PaymentTokenTest extends PaymentTestCase
{
    public function test_pemilik_mendapat_snap_token_dan_payment_tersimpan(): void
    {
        $booking = $this->heldBooking();

        Carbon::setTestNow('2026-12-04 10:02:30'); // sisa hold 7 menit 30 detik

        $this->actingAs($booking->user)
            ->postJson(route('payments.token', $booking), ['channel' => 'ewallet'])
            ->assertOk()
            ->assertJson([
                'token' => 'snap-token-1',
                'redirect' => route('bookings.show', $booking),
            ]);

        $payment = Payment::sole();
        $this->assertSame($booking->id, $payment->booking_id);
        $this->assertSame($booking->booking_code, $payment->midtrans_order_id);
        $this->assertSame('snap-token-1', $payment->snap_token);
        $this->assertSame('pending', $payment->status);

        $params = $this->gateway->calls[0];
        $this->assertSame(['order_id' => $booking->booking_code, 'gross_amount' => 100000], $params['transaction_details']);
        $this->assertSame(['SEAT-A1', 'SEAT-A2'], array_column($params['item_details'], 'id'));
        $this->assertSame(100000, array_sum(array_map(fn ($i) => $i['price'] * $i['quantity'], $params['item_details'])));
        $this->assertSame($booking->user->email, $params['customer_details']['email']);
        $this->assertSame(['start_time' => '2026-12-04 10:02:30 +0000', 'unit' => 'minute', 'duration' => 7], $params['expiry']);
        $this->assertSame(route('bookings.show', $booking), $params['callbacks']['finish']);
    }

    public function test_klik_kedua_memakai_token_yang_sama(): void
    {
        $booking = $this->heldBooking();

        $this->actingAs($booking->user)->postJson(route('payments.token', $booking), ['channel' => 'ewallet'])->assertJson(['token' => 'snap-token-1']);
        $this->actingAs($booking->user)->postJson(route('payments.token', $booking), ['channel' => 'ewallet'])->assertJson(['token' => 'snap-token-1']);

        $this->assertCount(1, $this->gateway->calls);
        $this->assertSame(1, Payment::count());
    }

    public function test_user_lain_mendapat_403(): void
    {
        $booking = $this->heldBooking();

        $this->actingAs(User::factory()->create())
            ->postJson(route('payments.token', $booking), ['channel' => 'ewallet'])
            ->assertForbidden();

        $this->assertCount(0, $this->gateway->calls);
    }

    public function test_tamu_tidak_bisa_meminta_token(): void
    {
        $booking = $this->heldBooking();
        auth()->logout();

        $this->postJson(route('payments.token', $booking), ['channel' => 'ewallet'])->assertUnauthorized();
    }

    public function test_booking_yang_lewat_waktu_tidak_bisa_dibayar(): void
    {
        $booking = $this->heldBooking();

        Carbon::setTestNow('2026-12-04 10:10:00');

        $this->actingAs($booking->user)
            ->postJson(route('payments.token', $booking), ['channel' => 'ewallet'])
            ->assertUnprocessable()
            ->assertJson(['message' => 'Batas waktu pembayaran sudah lewat. Silakan pesan ulang.']);

        $this->assertBookingStatus($booking, BookingStatus::Expired);
        $this->assertCount(0, $this->gateway->calls);
        $this->assertSame(0, Payment::count());
    }

    public function test_booking_lunas_tidak_bisa_dibayar_lagi(): void
    {
        $booking = $this->existingBooking(BookingStatus::Paid, ['C1'], now()->subMinute());

        $this->actingAs($booking->user)
            ->postJson(route('payments.token', $booking), ['channel' => 'ewallet'])
            ->assertUnprocessable()
            ->assertJson(['message' => 'Pemesanan ini sudah dibayar.']);
    }

    public function test_midtrans_gagal_mengembalikan_502_tanpa_payment(): void
    {
        $booking = $this->heldBooking();
        $this->gateway->fail = true;

        $this->actingAs($booking->user)
            ->postJson(route('payments.token', $booking), ['channel' => 'ewallet'])
            ->assertStatus(502)
            ->assertJson(['message' => 'Layanan pembayaran sedang tidak dapat dihubungi. Silakan coba lagi.']);

        $this->assertSame(0, Payment::count());
        $this->assertBookingStatus($booking, BookingStatus::Pending);
    }

    public function test_halaman_checkout_memuat_tombol_bayar_dan_snap_js(): void
    {
        $booking = $this->heldBooking();

        $this->actingAs($booking->user)
            ->get(route('checkout.show', $booking))
            ->assertOk()
            ->assertSee('Bayar Sekarang')
            ->assertSee('id="tombol-bayar"', false)
            ->assertSee('src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="SB-Mid-client-UJI"', false)
            ->assertDontSee(self::SERVER_KEY);
    }

    public function test_detail_pesanan_lunas_menampilkan_pembayaran_berhasil(): void
    {
        $booking = $this->bookingWithPayment();
        $this->postJson('/midtrans/notification', $this->notification($booking, 'settlement'))->assertOk();

        $this->actingAs($booking->user)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertSee('Pembayaran berhasil')
            ->assertSee('bank transfer');
    }
}
