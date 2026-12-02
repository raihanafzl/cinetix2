<?php

namespace App\Http\Controllers;

use App\Http\Requests\SeatSelectionRequest;
use App\Models\Showtime;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SeatSelectionController extends Controller
{
    public function __construct(private BookingService $bookings)
    {
    }

    public function show(Showtime $showtime): View
    {
        $showtime->load(['film', 'studio.cinema']);

        abort_if($showtime->startsAt()->lte(now()), 404);

        return view('seats.show', [
            'showtime' => $showtime,
            'rows' => $this->bookings->seatMap($showtime),
            'price' => $showtime->price(),
            'maxSeats' => BookingService::MAX_SEATS,
        ]);
    }

    public function store(SeatSelectionRequest $request, Showtime $showtime): RedirectResponse
    {
        $booking = $this->bookings->hold($request->user(), $showtime, $request->seatIds());

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', 'Kursi berhasil ditahan selama '.BookingService::HOLD_MINUTES.' menit. Selesaikan pembayaran sebelum waktu habis.');
    }
}
