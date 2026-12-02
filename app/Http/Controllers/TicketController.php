<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(private TicketService $tickets)
    {
    }

    public function show(Request $request, Booking $booking): View|RedirectResponse
    {
        abort_unless($booking->user_id === $request->user()->id, 403, 'Tiket ini bukan milik Anda.');

        if ($booking->status !== BookingStatus::Paid) {
            return redirect()->route('bookings.show', $booking)
                ->with('error', 'E-ticket tersedia setelah pembayaran lunas.');
        }

        $booking->load(['showtime.film', 'showtime.studio.cinema', 'bookingSeats.seat']);

        return view('tickets.show', [
            'booking' => $booking,
            'showtime' => $booking->showtime,
            'seatCodes' => $booking->bookingSeats->map(fn ($bs) => $bs->seat->code)->sort(SORT_NATURAL)->values(),
            'qrSvg' => $this->tickets->qrSvg($booking),
        ]);
    }
}
