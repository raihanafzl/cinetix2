<?php

namespace Tests\Feature\Payment;

use App\Enums\BookingStatus;
use App\Models\BookingSeat;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MidtransWebhookTest extends PaymentTestCase
{
    private function notify(array $payload)
    {
        return $this->postJson('/midtrans/notification', $payload);
    }

    // ---- Jalur utama ----

    public function test_settlement_mengubah_booking_menjadi_paid(): void
    {
        $booking = $this->bookingWithPayment();

        $this->notify($this->notification($booking, 'settlement'))
            ->assertOk()
            ->assertJson(['message' => 'OK', 'result' => 'booking lunas']);

        $booking->refresh();
        $this->assertSame(BookingStatus::Paid, $booking->status);
        $this->assertTrue($booking->paid_at->equalTo(now()));
        $this->assertSame(2, $booking->bookingSeats()->count(), 'Kursi tetap dimiliki booking lunas.');

        $payment = $booking->payment;
        $this->assertSame('settlement', $payment->status);
        $this->assertSame('bank_transfer', $payment->method);
        $this->assertSame('settlement', $payment->raw_response['transaction_status']);
    }

    public function test_capture_kartu_dengan_fraud_accept_menjadi_paid(): void
    {
        $booking = $this->bookingWithPayment();

        $this->notify($this->notification($booking, 'capture', ['payment_type' => 'credit_card', 'fraud_status' => 'accept']))
            ->assertOk();

        $this->assertBookingStatus($booking, BookingStatus::Paid);
    }

    public function test_capture_dengan_fraud_challenge_tetap_pending(): void
    {
        $booking = $this->bookingWithPayment();

        $this->notify($this->notification($booking, 'capture', ['fraud_status' => 'challenge']))->assertOk();

        $this->assertBookingStatus($booking, BookingStatus::Pending);
        $this->assertSame('capture', $booking->payment->fresh()->status);
    }

    public function test_status_pending_tidak_mengubah_booking(): void
    {
        $booking = $this->bookingWithPayment();

        $this->notify($this->notification($booking, 'pending'))
            ->assertOk()
            ->assertJson(['result' => 'tidak ada perubahan status booking']);

        $this->assertBookingStatus($booking, BookingStatus::Pending);
        $this->assertSame(2, BookingSeat::count());
    }

    public function test_expire_cancel_deny_mengubah_booking_menjadi_expired_dan_melepas_kursi(): void
    {
        foreach (['expire', 'cancel', 'deny', 'failure'] as $status) {
            $booking = $this->bookingWithPayment();

            $this->notify($this->notification($booking, $status))
                ->assertOk()
                ->assertJson(['result' => 'booking kedaluwarsa, kursi dilepas']);

            $booking->refresh();
            $this->assertSame(BookingStatus::Expired, $booking->status, $status);
            $this->assertSame(0, $booking->bookingSeats()->count(), $status);
            $this->assertSame($status, $booking->payment->status);

            // Kursi bebas lagi untuk pengujian status berikutnya.
            $this->assertSame(0, BookingSeat::count());
        }
    }

    // ---- Signature ----

    public function test_signature_salah_ditolak_403_tanpa_perubahan(): void
    {
        $booking = $this->bookingWithPayment();
        Log::spy();

        $this->notify($this->notification($booking, 'settlement', ['signature_key' => str_repeat('a', 128)]))
            ->assertForbidden()
            ->assertJson(['message' => 'Signature tidak valid.']);

        $this->assertBookingStatus($booking, BookingStatus::Pending);
        $this->assertSame('pending', $booking->payment->fresh()->status);
        $this->assertNull($booking->payment->fresh()->raw_response);
        Log::shouldHaveReceived('warning')->withArgs(fn ($msg) => Str::contains($msg, 'signature tidak valid'))->once();
    }

    public function test_signature_dengan_server_key_lain_ditolak(): void
    {
        $booking = $this->bookingWithPayment();

        $this->notify($this->notification($booking, 'settlement', serverKey: 'SB-Mid-server-PENYERANG'))
            ->assertForbidden();

        $this->assertBookingStatus($booking, BookingStatus::Pending);
    }

    public function test_tanpa_signature_ditolak(): void
    {
        $booking = $this->bookingWithPayment();
        $payload = $this->notification($booking, 'settlement');
        unset($payload['signature_key']);

        $this->notify($payload)->assertForbidden();
        $this->notify([])->assertForbidden();

        $this->assertBookingStatus($booking, BookingStatus::Pending);
    }

    public function test_nominal_diubah_setelah_ditandatangani_ditolak(): void
    {
        $booking = $this->bookingWithPayment();
        $payload = $this->notification($booking, 'settlement');
        $payload['gross_amount'] = '1.00';

        $this->notify($payload)->assertForbidden();

        $this->assertBookingStatus($booking, BookingStatus::Pending);
    }

    public function test_status_diubah_setelah_ditandatangani_ditolak(): void
    {
        $booking = $this->bookingWithPayment();
        $payload = $this->notification($booking, 'pending'); // status_code 201
        $payload['status_code'] = '200';

        $this->notify($payload)->assertForbidden();

        $this->assertBookingStatus($booking, BookingStatus::Pending);
    }

    public function test_ditolak_jika_server_key_belum_dikonfigurasi(): void
    {
        $booking = $this->bookingWithPayment();
        $payload = $this->notification($booking, 'settlement', serverKey: '');
        config(['services.midtrans.server_key' => null]);

        $this->notify($payload)->assertForbidden();

        $this->assertBookingStatus($booking, BookingStatus::Pending);
    }

    // ---- Data tidak cocok ----

    public function test_order_id_tidak_dikenal_404(): void
    {
        $booking = $this->bookingWithPayment();

        $this->notify($this->notification($booking, 'settlement', ['order_id' => 'CTX-TIDAKADA']))
            ->assertNotFound();

        $this->assertBookingStatus($booking, BookingStatus::Pending);
    }

    public function test_nominal_tidak_sama_dengan_total_booking_422(): void
    {
        $booking = $this->bookingWithPayment();

        // Signature valid, tapi nominalnya bukan total booking (Rp100.000).
        $this->notify($this->notification($booking, 'settlement', ['gross_amount' => '1000.00']))
            ->assertUnprocessable();

        $this->assertBookingStatus($booking, BookingStatus::Pending);
        $this->assertSame('pending', $booking->payment->fresh()->status);
    }

    // ---- Idempotensi & urutan ----

    public function test_notifikasi_ganda_aman_dan_booking_paid_tidak_diturunkan(): void
    {
        $booking = $this->bookingWithPayment();

        $this->notify($this->notification($booking, 'settlement'))->assertOk();
        $paidAt = $booking->fresh()->paid_at;

        $this->travel(5)->minutes();

        $this->notify($this->notification($booking, 'settlement'))
            ->assertOk()
            ->assertJson(['result' => 'sudah lunas, diabaikan']);
        $this->notify($this->notification($booking, 'expire'))->assertOk();

        $booking->refresh();
        $this->assertSame(BookingStatus::Paid, $booking->status);
        $this->assertTrue($booking->paid_at->equalTo($paidAt));
        $this->assertSame(2, $booking->bookingSeats()->count());
    }

    public function test_settlement_untuk_booking_yang_sudah_expired_dicatat_untuk_refund(): void
    {
        $booking = $this->bookingWithPayment();
        $this->travel(11)->minutes();
        $this->artisan('bookings:expire');
        Log::spy();

        $this->notify($this->notification($booking, 'settlement'))
            ->assertOk()
            ->assertJson(['result' => 'booking tidak pending, perlu refund manual']);

        $this->assertBookingStatus($booking, BookingStatus::Expired);
        $this->assertSame('settlement', $booking->payment->fresh()->status);
        Log::shouldHaveReceived('warning')->withArgs(fn ($msg) => Str::contains($msg, 'refund manual'))->once();
    }

    // ---- CSRF ----

    public function test_webhook_dikecualikan_dari_csrf_tapi_route_lain_tidak(): void
    {
        // Middleware CSRF sungguhan (test biasa melewatinya otomatis).
        $middleware = new class($this->app, $this->app['encrypter']) extends ValidateCsrfToken
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        };

        $this->app['session']->start();
        $next = fn () => response('lolos');

        $webhook = Request::create('/midtrans/notification', 'POST');
        $webhook->setLaravelSession($this->app['session.store']);
        $this->assertSame('lolos', $middleware->handle($webhook, $next)->getContent());

        $other = Request::create('/checkout/1/bayar', 'POST');
        $other->setLaravelSession($this->app['session.store']);
        $this->expectException(TokenMismatchException::class);
        $middleware->handle($other, $next);
    }

    public function test_webhook_bisa_dipanggil_tanpa_login(): void
    {
        $booking = $this->bookingWithPayment();
        auth()->logout();

        $this->notify($this->notification($booking, 'settlement'))->assertOk();

        $this->assertBookingStatus($booking, BookingStatus::Paid);
    }
}
