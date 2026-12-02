<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Models\Booking;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments)
    {
    }

    /**
     * Kembalikan snap_token untuk popup Snap. BusinessRuleException
     * (booking tidak bisa dibayar) dirender 422 JSON di bootstrap/app.php.
     */
    public function token(Request $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->user_id === $request->user()->id, 403, 'Pemesanan ini bukan milik Anda.');

        try {
            $token = $this->payments->createSnapToken($booking);
        } catch (PaymentGatewayException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }

        return response()->json([
            'token' => $token,
            'redirect' => route('bookings.show', $booking),
        ]);
    }
}
