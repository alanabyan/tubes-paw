<?php

namespace App\Http\Controllers;

use App\Actions\HandleMidtransNotification;
use App\Services\Midtrans;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Webhook HTTP notification Midtrans (PRD Alur 1 langkah 6–8).
 *
 * Daftarkan URL ini di dashboard Midtrans: Settings → Payment → Notification URL.
 */
class MidtransNotificationController extends Controller
{
    public function __invoke(Request $request, Midtrans $midtrans, HandleMidtransNotification $handleNotification): JsonResponse
    {
        $payload = $request->json()->all();

        if (! $midtrans->hasValidSignature($payload)) {
            Log::warning('Notifikasi Midtrans dengan signature tidak valid', [
                'order_id' => $payload['order_id'] ?? null,
                'ip' => $request->ip(),
            ]);

            return response()->json(['message' => 'Invalid signature.'], 403);
        }

        $handleNotification->handle($payload);

        return response()->json(['message' => 'OK']);
    }
}
