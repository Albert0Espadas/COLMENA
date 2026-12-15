<?php

namespace App\Http\Controllers;

use App\Services\SupplierService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SupplierController extends Controller
{
    public function __construct(
        private SupplierService $supplierService
    ) {}

    // MOSTRAR SOLICITUD
    public function index(Request $request): Response
    {
        $user = $request->user();

        abort_unless(
            $user->isCustomer() || $user->isSupplier(),
            403
        );

        $supplier = $user->supplier()->first();

        return Inertia::render('Supplier/Index', [
            'supplier' => $supplier,
        ]);
    }


    // REGISTRAR SOLICITUD
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->isCustomer(), 403);

        // VALIDAR DATOS
        $data = $request->validate([
            'business_name' => 'required|string|max:200',
            'phone' => 'required|string|max:20',
            'description' => 'nullable|string|max:2000',
            'address' => 'required|string|max:500',
        ]);

        // REGISTRAR PROVEEDOR
        $this->supplierService->register($user, $data);

        return redirect()
            ->route('supplier.index')
            ->with('success', 'Solicitud enviada correctamente.');
    }
}
