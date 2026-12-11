<?php

namespace Tests\Feature\Payment;

use App\Enums\BookingStatus;
use App\Enums\PaymentChannel;
use App\Models\Booking;
use App\Models\Payment;

/** Pemilihan metode pembayaran (E-Wallet / Transfer Bank) di checkout. */
class PaymentChannelTest extends PaymentTestCase
{
    private function requestToken(Booking $booking, ?string $channel)
    {
        return $this->actingAs($booking->user)->postJson(
            route('payments.token', $booking),
            $channel === null ? [] : ['channel' => $channel],
        );
    }

    public function test_e_wallet_hanya_mengaktifkan_metode_e_wallet(): void
    {
        $booking = $this->heldBooking();

        $this->requestToken($booking, 'ewallet')->assertOk()->assertJson(['token' => 'snap-token-1']);

        $this->assertSame(['gopay', 'shopeepay', 'other_qris'], $this->gateway->calls[0]['enabled_payments']);
        $this->assertSame(PaymentChannel::Ewallet, Payment::sole()->channel);
    }

    public function test_transfer_bank_hanya_mengaktifkan_virtual_account(): void
    {
        $booking = $this->heldBooking();

        $this->requestToken($booking, 'bank_transfer')->assertOk();

        $this->assertSame(
            ['bca_va', 'bni_va', 'bri_va', 'echannel', 'permata_va', 'other_va'],
            $this->gateway->calls[0]['enabled_payments'],
        );
        $this->assertSame(PaymentChannel::BankTransfer, Payment::sole()->channel);
    }

    public function test_tanpa_metode_ditolak(): void
    {
        $booking = $this->heldBooking();

        $this->requestToken($booking, null)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['channel' => 'Pilih metode pembayaran terlebih dahulu.']);

        $this->assertCount(0, $this->gateway->calls);
        $this->assertSame(0, Payment::count());
    }

    public function test_metode_tidak_dikenal_ditolak(): void
    {
        $booking = $this->heldBooking();

        $this->requestToken($booking, 'kartu_kredit')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['channel' => 'Metode pembayaran tidak dikenal.']);

        $this->assertCount(0, $this->gateway->calls);
    }

    public function test_ganti_metode_membuat_order_midtrans_baru(): void
    {
        $booking = $this->heldBooking();
        $code = $booking->booking_code;

        $this->requestToken($booking, 'ewallet')->assertJson(['token' => 'snap-token-1']);
        $this->requestToken($booking, 'bank_transfer')->assertJson(['token' => 'snap-token-2']);
        $this->requestToken($booking, 'ewallet')->assertJson(['token' => 'snap-token-3']);
        // Metode sama dengan yang terakhir: token dipakai ulang.
        $this->requestToken($booking, 'ewallet')->assertJson(['token' => 'snap-token-3']);

        $this->assertSame(
            [$code, "{$code}-2", "{$code}-3"],
            array_map(fn ($c) => $c['transaction_details']['order_id'], $this->gateway->calls),
        );

        $payment = Payment::sole();
        $this->assertSame("{$code}-3", $payment->midtrans_order_id);
        $this->assertSame(PaymentChannel::Ewallet, $payment->channel);
        $this->assertSame('snap-token-3', $payment->snap_token);
    }

    public function test_order_lama_yang_kedaluwarsa_tidak_membatalkan_booking(): void
    {
        $booking = $this->heldBooking();
        $this->requestToken($booking, 'ewallet');
        $this->requestToken($booking, 'bank_transfer'); // order aktif: {code}-2

        $this->postJson('/midtrans/notification', $this->notification($booking, 'expire'))
            ->assertOk();

        $this->assertBookingStatus($booking, BookingStatus::Pending);
        $this->assertSame(2, $booking->bookingSeats()->count());
        $this->assertSame('pending', Payment::sole()->status);
    }

    public function test_order_terbaru_yang_kedaluwarsa_membatalkan_booking(): void
    {
        $booking = $this->heldBooking();
        $this->requestToken($booking, 'ewallet');
        $this->requestToken($booking, 'bank_transfer');

        $this->postJson('/midtrans/notification', $this->notification($booking, 'expire', [
            'order_id' => $booking->booking_code.'-2',
        ]))->assertOk();

        $this->assertBookingStatus($booking, BookingStatus::Expired);
        $this->assertSame(0, $booking->bookingSeats()->count());
    }

    public function test_order_terbaru_yang_dibayar_membuat_booking_lunas(): void
    {
        $booking = $this->heldBooking();
        $this->requestToken($booking, 'ewallet');
        $this->requestToken($booking, 'bank_transfer');

        $this->postJson('/midtrans/notification', $this->notification($booking, 'settlement', [
            'order_id' => $booking->booking_code.'-2',
            'payment_type' => 'bank_transfer',
        ]))->assertOk();

        $this->assertBookingStatus($booking, BookingStatus::Paid);
        $this->assertSame('settlement', Payment::sole()->status);
    }

    public function test_order_lama_yang_ternyata_dibayar_tetap_membuat_booking_lunas(): void
    {
        // User sempat membayar lewat popup pertama setelah mengganti metode.
        $booking = $this->heldBooking();
        $this->requestToken($booking, 'ewallet');
        $this->requestToken($booking, 'bank_transfer');

        $this->postJson('/midtrans/notification', $this->notification($booking, 'settlement', [
            'payment_type' => 'gopay',
        ]))->assertOk();

        $this->assertBookingStatus($booking, BookingStatus::Paid);
        $payment = Payment::sole();
        $this->assertSame($booking->booking_code, $payment->midtrans_order_id);
        $this->assertSame('gopay', $payment->method);
    }

    public function test_pembayaran_ganda_tidak_mengubah_order_yang_tercatat(): void
    {
        $booking = $this->heldBooking();
        $this->requestToken($booking, 'ewallet');
        $this->requestToken($booking, 'bank_transfer');

        $this->postJson('/midtrans/notification', $this->notification($booking, 'settlement', [
            'order_id' => $booking->booking_code.'-2',
        ]))->assertOk();
        $this->postJson('/midtrans/notification', $this->notification($booking, 'settlement', [
            'payment_type' => 'gopay',
        ]))->assertOk();

        $this->assertBookingStatus($booking, BookingStatus::Paid);
        $payment = Payment::sole();
        $this->assertSame($booking->booking_code.'-2', $payment->midtrans_order_id);
        $this->assertSame('bank_transfer', $payment->method);
    }

    public function test_order_dengan_sufiks_tak_dikenal_404(): void
    {
        $booking = $this->heldBooking();
        $this->requestToken($booking, 'ewallet');

        $this->postJson('/midtrans/notification', $this->notification($booking, 'settlement', [
            'order_id' => 'CTX-TIDAKADA-2',
        ]))->assertNotFound();

        $this->assertBookingStatus($booking, BookingStatus::Pending);
    }

    public function test_checkout_menampilkan_pilihan_metode(): void
    {
        $booking = $this->heldBooking();

        $this->actingAs($booking->user)->get(route('checkout.show', $booking))
            ->assertOk()
            ->assertSee('Metode Pembayaran')
            ->assertSee('E-Wallet')
            ->assertSee('GoPay, ShopeePay, atau QRIS')
            ->assertSee('Transfer Bank')
            ->assertSee('value="ewallet"', false)
            ->assertSee('value="bank_transfer"', false);
    }

    public function test_checkout_mengingat_metode_terakhir(): void
    {
        $booking = $this->heldBooking();
        $this->requestToken($booking, 'bank_transfer');

        $this->actingAs($booking->user)->get(route('checkout.show', $booking))
            ->assertSee("channel: 'bank_transfer'", false);
    }
}
