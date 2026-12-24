<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SupplierRequest;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        return $this->listWithForm(null);
    }

    public function create(): View
    {
        return $this->listWithForm(new Supplier);
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        $supplier = Supplier::create($request->validated());

        return redirect()->route('admin.suppliers.index')
            ->with('status', "Supplier {$supplier->name} ditambahkan.");
    }

    public function edit(Supplier $supplier): View
    {
        return $this->listWithForm($supplier);
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->validated());

        return redirect()->route('admin.suppliers.index', $request->only('page'))
            ->with('status', "Supplier {$supplier->name} diperbarui.");
    }

    public function destroy(Request $request, Supplier $supplier): RedirectResponse
    {
        if ($supplier->restockRequests()->exists()) {
            return back()->withErrors([
                'supplier' => "Supplier {$supplier->name} tidak bisa dihapus karena sudah dipakai di pengajuan restok.",
            ]);
        }

        $supplier->delete();

        return redirect()->route('admin.suppliers.index', $request->only('page'))
            ->with('status', "Supplier {$supplier->name} dihapus.");
    }

    /**
     * Daftar supplier; form tambah atau ubah terbuka di dalam daftar bila `$formSupplier` diisi.
     */
    private function listWithForm(?Supplier $formSupplier): View
    {
        return view('admin.suppliers.index', [
            'suppliers' => Supplier::query()
                ->withCount('restockRequests')
                ->orderBy('name')
                ->paginate(20)
                ->withPath(route('admin.suppliers.index')),
            'formSupplier' => $formSupplier,
        ]);
    }
}
