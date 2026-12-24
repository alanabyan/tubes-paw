<?php

namespace App\Http\Controllers\Owner;

use App\Actions\DecideRestockRequest;
use App\Enums\RestockStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\RestockRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Persetujuan restok oleh owner (PRD O3, Aturan 8).
 */
class RestockController extends Controller
{
    public function index(): View
    {
        $with = ['product', 'supplier', 'requestedBy', 'approvedBy'];

        $pending = RestockRequest::query()->with($with)->where('status', RestockStatus::Pending)->oldest('id')->get();

        return view('owner.restocks.index', [
            'pending' => $pending,
            'stockScale' => Product::gaugeScaleFor(
                $pending->toBase()->map(fn (RestockRequest $restock): ?float => $restock->product->stockRatio((float) $restock->requested_kg)),
            ),
            'history' => RestockRequest::query()
                ->with($with)
                ->whereNot('status', RestockStatus::Pending)
                ->latest('updated_at')
                ->latest('id')
                ->paginate(10),
        ]);
    }

    public function approve(Request $request, RestockRequest $restock, DecideRestockRequest $decideRestockRequest): RedirectResponse
    {
        $decideRestockRequest->handle($restock, approve: true, owner: $request->user());

        return redirect()->route('owner.restocks.index')
            ->with('status', "Restok {$restock->product->name} disetujui. Admin akan mencatat saat barang datang.");
    }

    public function reject(Request $request, RestockRequest $restock, DecideRestockRequest $decideRestockRequest): RedirectResponse
    {
        $decideRestockRequest->handle($restock, approve: false, owner: $request->user());

        return redirect()->route('owner.restocks.index')
            ->with('status', "Restok {$restock->product->name} ditolak.");
    }
}
