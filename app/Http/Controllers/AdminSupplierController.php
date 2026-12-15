<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Services\SupplierService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AdminSupplierController extends Controller
{
    public function __construct(
        private SupplierService $supplierService
    ) {}

    // LISTAR PROVEEDORES
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isAdmin(), 403);

        $suppliers = Supplier::query()
            ->with('user:id,name,email')
            ->latest()
            ->paginate(15);

        return Inertia::render('Admin/Suppliers/Index', [
            'suppliers' => $suppliers,
        ]);
    }


    // MOSTRAR PROVEEDOR
    public function show(
        Request $request,
        Supplier $supplier
    ): Response
    {
        abort_unless($request->user()->isAdmin(), 403);

        $supplier->load([
            'user:id,name,email',
            'reviewer:id,name',
        ]);

        return Inertia::render('Admin/Suppliers/Show', [
            'supplier' => $supplier,
        ]);
    }


    // APROBAR PROVEEDOR
    public function approve(
        Request $request,
        Supplier $supplier
    ): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $this->supplierService->approve(
            $request->user(),
            $supplier
        );

        return redirect()
            ->route('admin.suppliers.index')
            ->with('success', 'Proveedor aprobado correctamente.');
    }


    // RECHAZAR PROVEEDOR
    public function reject(
        Request $request,
        Supplier $supplier
    ): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        // VALIDAR MOTIVO
        $data = $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        $this->supplierService->reject(
            $request->user(),
            $supplier,
            $data['reason']
        );

        return redirect()
            ->route('admin.suppliers.index')
            ->with('success', 'Proveedor rechazado correctamente.');
    }
}
