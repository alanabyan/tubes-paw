<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SupplierRequest;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Kelola daftar supplier oleh admin (PRD A8).
 *
 * Supplier yang sudah pernah dipakai di pengajuan restok tidak bisa dihapus,
 * supaya riwayat restok tetap utuh.
 */
class SupplierController extends Controller
{
    public function index(): View
    {
        return view('admin.suppliers.index', [
            'suppliers' => Supplier::query()->withCount('restockRequests')->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.suppliers.create', ['supplier' => new Supplier]);
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        $supplier = Supplier::create($request->validated());

        return redirect()->route('admin.suppliers.index')
            ->with('status', "Supplier {$supplier->name} ditambahkan.");
    }

    public function edit(Supplier $supplier): View
    {
        return view('admin.suppliers.edit', ['supplier' => $supplier]);
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->validated());

        return redirect()->route('admin.suppliers.index')
            ->with('status', "Supplier {$supplier->name} diperbarui.");
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->restockRequests()->exists()) {
            return back()->withErrors([
                'supplier' => "Supplier {$supplier->name} tidak bisa dihapus karena sudah dipakai di pengajuan restok.",
            ]);
        }

        $supplier->delete();

        return redirect()->route('admin.suppliers.index')
            ->with('status', "Supplier {$supplier->name} dihapus.");
    }
}
