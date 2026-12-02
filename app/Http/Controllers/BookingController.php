<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function show(Request $request, Booking $booking): View
    {
        abort_unless($booking->user_id === $request->user()->id, 403, 'Pemesanan ini bukan milik Anda.');

        $booking->load(['showtime.film', 'showtime.studio.cinema', 'bookingSeats.seat', 'payment']);

        return view('bookings.show', [
            'booking' => $booking,
            'seatCodes' => $booking->bookingSeats
                ->map(fn ($bs) => $bs->seat->code)
                ->sort(SORT_NATURAL)
                ->values(),
        ]);
    }
}
