<?php

namespace App\Http\Controllers;

use App\Http\Requests\TrackOrderRequest;
use App\Services\OrderAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Cek pesanan dengan kode pesanan + no. HP atau email (PRD C6).
 */
class TrackOrderController extends Controller
{
    public function create(Request $request): View
    {
        return view('orders.track', [
            'code' => $request->string('kode')->upper()->limit(30, '')->value(),
        ]);
    }

    public function store(TrackOrderRequest $request, OrderAccess $access): RedirectResponse
    {
        $order = $request->matchingOrder();

        // Pesan sama untuk kode salah maupun kontak salah, supaya tidak bisa menebak kode.
        if ($order === null) {
            return redirect()->route('orders.track')
                ->withInput($request->only('code'))
                ->withErrors(['code' => 'Kode pesanan dan no. HP/email tidak cocok.']);
        }

        $access->grant($order->code);

        return redirect()->route('orders.show', $order->code);
    }
}
