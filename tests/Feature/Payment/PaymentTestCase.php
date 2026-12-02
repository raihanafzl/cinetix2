<?php

namespace Tests\Feature\Payment;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use App\Services\Midtrans\SnapGateway;
use Tests\Feature\Booking\BookingTestCase;

/**
 * Waktu dibekukan: Jumat 4 Des 2026 10:00. Kunci Midtrans palsu diset lewat config().
 */
abstract class PaymentTestCase extends BookingTestCase
{
    protected const SERVER_KEY = 'SB-Mid-server-UJI-BUKAN-KUNCI-ASLI';

    protected FakeSnapGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.server_key' => self::SERVER_KEY,
            'services.midtrans.client_key' => 'SB-Mid-client-UJI',
            'services.midtrans.is_production' => false,
            'services.midtrans.snap_js_url' => 'https://app.sandbox.midtrans.com/snap/snap.js',
        ]);

        $this->gateway = new FakeSnapGateway;
        $this->app->instance(SnapGateway::class, $this->gateway);
    }

    /** Booking pending milik user baru, 2 kursi × Rp50.000 (Sabtu). */
    protected function heldBooking(?User $user = null): Booking
    {
        $user ??= User::factory()->create();
        $this->book($user, $this->seatIds('A1', 'A2'))->assertSessionMissing('error');

        return Booking::where('user_id', $user->id)->sole();
    }

    /** Booking pending yang sudah punya transaksi Snap (payments row). */
    protected function bookingWithPayment(): Booking
    {
        $booking = $this->heldBooking();

        Payment::create([
            'booking_id' => $booking->id,
            'midtrans_order_id' => $booking->booking_code,
            'snap_token' => 'snap-token-lama',
            'status' => 'pending',
        ]);

        return $booking->refresh();
    }

    /** Payload notifikasi Midtrans dengan signature yang benar (bisa ditimpa). */
    protected function notification(Booking $booking, string $status, array $overrides = [], ?string $serverKey = null): array
    {
        $payload = array_merge([
            'transaction_time' => '2026-12-04 10:02:00',
            'transaction_status' => $status,
            'transaction_id' => 'trx-'.$booking->id,
            'status_message' => 'midtrans payment notification',
            'status_code' => match ($status) {
                'settlement', 'capture' => '200',
                'pending' => '201',
                'deny' => '202',
                default => '407',
            },
            'payment_type' => 'bank_transfer',
            'order_id' => $booking->booking_code,
            'gross_amount' => number_format($booking->total_price, 2, '.', ''),
            'fraud_status' => 'accept',
            'currency' => 'IDR',
        ], $overrides);

        $payload['signature_key'] ??= hash('sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].($serverKey ?? self::SERVER_KEY));

        return $payload;
    }

    protected function assertBookingStatus(Booking $booking, BookingStatus $status): void
    {
        $this->assertSame($status, $booking->fresh()->status);
    }
}
