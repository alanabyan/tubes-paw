<?php

namespace App\Http\Controllers;

use App\Actions\HandleMidtransNotification;
use App\Models\Payment;
use App\Services\Midtrans;
use App\Services\MidtransException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Webhook HTTP notification Midtrans (PRD Alur 1 langkah 6–8).
 *
 * Isi notifikasi tidak dipercaya begitu saja: notifikasi hanya menjadi pemicu,
 * lalu status asli diambil langsung dari API Midtrans (GET /v2/{order_id}/status,
 * memakai server key). Dengan begitu notifikasi palsu tidak bisa menandai
 * pesanan lunas, dan notifikasi test dari dashboard Midtrans tetap dibalas 200.
 *
 * Daftarkan URL ini di dashboard Midtrans: Settings → Payment → Notification URL.
 */
class MidtransNotificationController extends Controller
{
    public function __invoke(Request $request, Midtrans $midtrans, HandleMidtransNotification $handleNotification): JsonResponse
    {
        $midtransOrderId = (string) $request->input('order_id', '');

        // Order_id yang bukan milik kita (mis. notifikasi test dashboard) cukup diakui lalu diabaikan.
        if ($midtransOrderId === '' || ! Payment::query()->where('midtrans_order_id', $midtransOrderId)->exists()) {
            return response()->json(['message' => 'Ignored.']);
        }

        try {
            $handleNotification->handle($midtrans->transactionStatus($midtransOrderId));
        } catch (MidtransException $exception) {
            Log::error('Gagal memproses notifikasi Midtrans', [
                'midtrans_order_id' => $midtransOrderId,
                'error' => $exception->getMessage(),
            ]);

            // Balas error supaya Midtrans mengirim ulang notifikasinya nanti.
            return response()->json(['message' => 'Temporarily unavailable.'], 503);
        }

        return response()->json(['message' => 'OK']);
    }
}
