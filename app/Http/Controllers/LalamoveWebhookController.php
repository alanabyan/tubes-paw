<?php

namespace App\Http\Controllers;

use App\Actions\HandleLalamoveWebhook;
use App\Services\Lalamove;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Webhook status pengiriman Lalamove (PRD Alur 2 langkah 4–6, /lalamove/webhook).
 *
 * Lalamove mengetes URL ini dengan request tanpa isi dan mewajibkan balasan 200,
 * jadi request kosong langsung diakui. Request berisi harus lolos cek signature.
 *
 * Daftarkan URL-nya dengan: php artisan lalamove:webhook
 */
class LalamoveWebhookController extends Controller
{
    public function __invoke(Request $request, Lalamove $lalamove, HandleLalamoveWebhook $handleWebhook): JsonResponse
    {
        $rawBody = $request->getContent();

        if (trim($rawBody) === '' || $request->input('data') === null) {
            return response()->json(['message' => 'OK']);
        }

        if (! $lalamove->hasValidWebhookSignature($rawBody, '/'.ltrim($request->path(), '/'))) {
            Log::warning('Webhook Lalamove ditolak: signature tidak valid', [
                'event_id' => $request->input('eventId'),
                'event_type' => $request->input('eventType'),
                'path' => '/'.ltrim($request->path(), '/'),
            ]);

            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $handled = $handleWebhook->handle($request->json()->all());

        return response()->json(['message' => $handled ? 'OK' : 'Ignored.']);
    }
}
