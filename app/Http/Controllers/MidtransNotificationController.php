<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\InvalidSignatureException;
use App\Services\PaymentService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Webhook Midtrans (POST /midtrans/notification). Publik dan dikecualikan
 * dari CSRF; keasliannya dijamin lewat verifikasi signature_key.
 */
class MidtransNotificationController extends Controller
{
    public function __invoke(Request $request, PaymentService $payments): JsonResponse
    {
        $payload = $request->json()->all() ?: $request->all();

        try {
            $result = $payments->handleNotification($payload);
        } catch (InvalidSignatureException $e) {
            Log::warning('Notifikasi Midtrans ditolak: signature tidak valid', [
                'order_id' => is_scalar($payload['order_id'] ?? null) ? $payload['order_id'] : null,
                'reason' => $e->getMessage(),
                'ip' => $request->ip(),
            ]);

            return response()->json(['message' => 'Signature tidak valid.'], 403);
        } catch (ModelNotFoundException) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        } catch (BusinessRuleException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        Log::info('Notifikasi Midtrans diproses', [
            'order_id' => $payload['order_id'],
            'transaction_status' => $payload['transaction_status'] ?? null,
            'result' => $result,
        ]);

        return response()->json(['message' => 'OK', 'result' => $result]);
    }
}
