<?php

namespace App\Http\Controllers;

use App\Actions\ExpireOverdueOrders;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Pengganti Laravel Scheduler di Vercel (serverless, tanpa `schedule:run`).
 *
 * Vercel Cron memanggil endpoint ini dengan header
 * "Authorization: Bearer <CRON_SECRET>". Tanpa CRON_SECRET, endpoint ditutup.
 */
class CronController extends Controller
{
    public function expireOrders(Request $request, ExpireOverdueOrders $expireOverdueOrders): JsonResponse
    {
        $this->authorizeCron($request);

        return response()->json(['expired' => $expireOverdueOrders->handle()]);
    }

    private function authorizeCron(Request $request): void
    {
        $secret = (string) config('services.cron.secret');

        abort_if(
            $secret === '' || ! hash_equals('Bearer '.$secret, (string) $request->header('Authorization')),
            403,
        );
    }
}
