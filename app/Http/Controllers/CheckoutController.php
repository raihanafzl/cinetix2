<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(private BookingService $bookings)
    {
    }

    public function show(Request $request, Booking $booking): View|RedirectResponse
    {
        abort_unless($booking->user_id === $request->user()->id, 403, 'Pemesanan ini bukan milik Anda.');

        $booking = $this->bookings->ensureFresh($booking);

        if ($booking->status !== BookingStatus::Pending) {
            $message = match ($booking->status) {
                BookingStatus::Expired => 'Batas waktu pembayaran sudah lewat. Kursi telah dilepas.',
                BookingStatus::Paid => 'Pemesanan ini sudah dibayar.',
                default => 'Pemesanan ini sudah dibatalkan.',
            };

            return redirect()->route('bookings.show', $booking)->with(
                $booking->status === BookingStatus::Paid ? 'success' : 'error',
                $message,
            );
        }

        $booking->load(['showtime.film', 'showtime.studio.cinema', 'bookingSeats.seat']);

        return view('checkout.show', [
            'booking' => $booking,
            'showtime' => $booking->showtime,
            'seatCodes' => $booking->bookingSeats->map(fn ($bs) => $bs->seat->code)->sort(SORT_NATURAL)->values(),
            'pricePerSeat' => (int) ($booking->bookingSeats->first()?->price ?? 0),
            'secondsLeft' => max(0, (int) now()->diffInSeconds($booking->expires_at, false)),
            'snapJsUrl' => config('services.midtrans.snap_js_url'),
            'clientKey' => config('services.midtrans.client_key'),
        ]);
    }
}
