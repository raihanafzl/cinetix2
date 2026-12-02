<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\InvalidSignatureException;
use App\Exceptions\PaymentGatewayException;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\Midtrans\SnapGateway;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class PaymentService
{
    /** Status transaksi Midtrans yang berarti dana diterima. */
    private const PAID_STATUSES = ['settlement'];

    /** Status transaksi Midtrans yang berarti pembayaran gagal/berakhir. */
    private const FAILED_STATUSES = ['expire', 'cancel', 'deny', 'failure'];

    public function __construct(
        private SnapGateway $gateway,
        private BookingService $bookings,
    ) {
    }

    /**
     * Buat (atau pakai ulang) snap_token untuk booking pending.
     *
     * @throws BusinessRuleException jika booking tidak bisa dibayar
     * @throws PaymentGatewayException jika Midtrans gagal
     */
    public function createSnapToken(Booking $booking): string
    {
        $booking = $this->bookings->ensureFresh($booking);

        if ($booking->status !== BookingStatus::Pending) {
            throw new BusinessRuleException(match ($booking->status) {
                BookingStatus::Paid => 'Pemesanan ini sudah dibayar.',
                BookingStatus::Expired => 'Batas waktu pembayaran sudah lewat. Silakan pesan ulang.',
                default => 'Pemesanan ini tidak bisa dibayar.',
            });
        }

        return DB::transaction(function () use ($booking) {
            // Kunci agar klik ganda tidak membuat dua transaksi Midtrans.
            $booking = Booking::with(['payment', 'user', 'bookingSeats.seat', 'showtime.film'])
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if ($booking->payment?->snap_token) {
                return $booking->payment->snap_token;
            }

            try {
                $token = $this->gateway->createToken($this->snapParams($booking));
            } catch (Throwable $e) {
                Log::error('Midtrans gagal membuat snap token', [
                    'booking_code' => $booking->booking_code,
                    'error' => $e->getMessage(),
                ]);

                throw new PaymentGatewayException('Layanan pembayaran sedang tidak dapat dihubungi. Silakan coba lagi.', previous: $e);
            }

            Payment::updateOrCreate(
                ['booking_id' => $booking->id],
                [
                    'midtrans_order_id' => $booking->booking_code,
                    'snap_token' => $token,
                    'status' => 'pending',
                ],
            );

            return $token;
        });
    }

    /**
     * Parameter transaksi Snap. order_id = booking_code; expiry mengikuti
     * sisa waktu hold agar Midtrans tidak menerima pembayaran setelah kursi dilepas.
     */
    public function snapParams(Booking $booking): array
    {
        $title = Str::limit($booking->showtime->film->title, 30, '');

        $items = $booking->bookingSeats
            ->sortBy(fn ($bs) => $bs->seat->code, SORT_NATURAL)
            ->map(fn ($bs) => [
                'id' => 'SEAT-'.$bs->seat->code,
                'price' => (int) $bs->price,
                'quantity' => 1,
                'name' => Str::limit("Tiket {$title} - {$bs->seat->code}", 50, ''),
            ])
            ->values()
            ->all();

        $secondsLeft = max(0, (int) now()->diffInSeconds($booking->expires_at, false));

        return [
            'transaction_details' => [
                'order_id' => $booking->booking_code,
                'gross_amount' => (int) $booking->total_price,
            ],
            'item_details' => $items,
            'customer_details' => [
                'first_name' => $booking->user->name,
                'email' => $booking->user->email,
                'phone' => $booking->user->phone,
            ],
            'expiry' => [
                'start_time' => now()->format('Y-m-d H:i:s O'),
                'unit' => 'minute',
                'duration' => max(1, intdiv($secondsLeft, 60)),
            ],
            'callbacks' => [
                'finish' => route('bookings.show', $booking),
            ],
        ];
    }

    /**
     * Proses notifikasi (webhook) Midtrans.
     *
     * @return string ringkasan tindakan, untuk log dan respons
     *
     * @throws InvalidSignatureException
     * @throws ModelNotFoundException jika order_id tidak dikenal
     * @throws BusinessRuleException jika nominal tidak cocok
     */
    public function handleNotification(array $payload): string
    {
        $this->verifySignature($payload);

        $payment = Payment::where('midtrans_order_id', (string) $payload['order_id'])->firstOrFail();

        return DB::transaction(function () use ($payment, $payload) {
            $booking = Booking::lockForUpdate()->findOrFail($payment->booking_id);

            if ((int) round((float) $payload['gross_amount']) !== (int) $booking->total_price) {
                Log::warning('Notifikasi Midtrans: nominal tidak cocok', [
                    'order_id' => $payload['order_id'],
                    'gross_amount' => $payload['gross_amount'],
                    'total_price' => $booking->total_price,
                ]);

                throw new BusinessRuleException('Nominal pembayaran tidak sesuai dengan pemesanan.');
            }

            $transactionStatus = (string) ($payload['transaction_status'] ?? '');
            $fraudStatus = (string) ($payload['fraud_status'] ?? '');

            $payment->update([
                'status' => $transactionStatus,
                'method' => $payload['payment_type'] ?? $payment->method,
                'raw_response' => $payload,
            ]);

            $isPaid = in_array($transactionStatus, self::PAID_STATUSES, true)
                || ($transactionStatus === 'capture' && $fraudStatus === 'accept');
            $isFailed = in_array($transactionStatus, self::FAILED_STATUSES, true);

            if ($booking->status === BookingStatus::Paid) {
                // Idempoten: booking lunas tidak pernah diturunkan statusnya.
                return 'sudah lunas, diabaikan';
            }

            if ($isPaid) {
                if ($booking->status !== BookingStatus::Pending) {
                    // Kursi sudah dilepas (mungkin sudah dibeli orang lain).
                    Log::warning('Pembayaran diterima untuk booking yang tidak lagi pending: perlu refund manual', [
                        'booking_code' => $booking->booking_code,
                        'booking_status' => $booking->status->value,
                        'transaction_status' => $transactionStatus,
                    ]);

                    return 'booking tidak pending, perlu refund manual';
                }

                $booking->update(['status' => BookingStatus::Paid, 'paid_at' => now()]);

                return 'booking lunas';
            }

            if ($isFailed && $booking->status === BookingStatus::Pending) {
                $booking->bookingSeats()->delete();
                $booking->update(['status' => BookingStatus::Expired]);

                return 'booking kedaluwarsa, kursi dilepas';
            }

            return 'tidak ada perubahan status booking';
        });
    }

    /**
     * signature_key = sha512(order_id + status_code + gross_amount + server_key).
     */
    public function verifySignature(array $payload): void
    {
        $serverKey = (string) config('services.midtrans.server_key');

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $field) {
            if (! isset($payload[$field]) || ! is_scalar($payload[$field])) {
                throw new InvalidSignatureException("Field {$field} tidak ada.");
            }
        }

        if ($serverKey === '') {
            throw new InvalidSignatureException('MIDTRANS_SERVER_KEY belum diisi.');
        }

        $expected = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$serverKey);

        if (! hash_equals($expected, (string) $payload['signature_key'])) {
            throw new InvalidSignatureException('signature_key tidak cocok.');
        }
    }
}
