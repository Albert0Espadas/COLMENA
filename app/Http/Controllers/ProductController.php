<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Supplier;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __construct(
        private ProductService $productService
    ) {}

    // LISTAR PRODUCTOS
    public function index(Request $request): Response
    {
        $supplier = $this->getApprovedSupplier($request);

        $products = $supplier->products()
            ->latest()
            ->paginate(15);

        return Inertia::render('Products/Index', [
            'products' => $products,
        ]);
    }


    // MOSTRAR FORMULARIO
    public function create(Request $request): Response
    {
        $this->getApprovedSupplier($request);

        return Inertia::render('Products/Create');
    }


    // REGISTRAR PRODUCTO
    public function store(Request $request): RedirectResponse
    {
        $this->getApprovedSupplier($request);

        $data = $this->validateProduct($request);

        $this->productService->create(
            $request->user(),
            $data
        );

        return redirect()
            ->route('products.index')
            ->with('success', 'Producto registrado correctamente.');
    }


    // MOSTRAR FORMULARIO DE EDICION
    public function edit(
        Request $request,
        Product $product
    ): Response
    {
        $this->validateOwnership($request, $product);

        return Inertia::render('Products/Edit', [
            'product' => $product,
        ]);
    }


    // ACTUALIZAR PRODUCTO
    public function update(
        Request $request,
        Product $product
    ): RedirectResponse
    {
        $this->validateOwnership($request, $product);

        $data = $this->validateProduct($request);

        $this->productService->update(
            $request->user(),
            $product,
            $data
        );

        return redirect()
            ->route('products.index')
            ->with('success', 'Producto actualizado correctamente.');
    }


    // ACTIVAR PRODUCTO
    public function activate(
        Request $request,
        Product $product
    ): RedirectResponse
    {
        $this->validateOwnership($request, $product);

        $this->productService->activate(
            $request->user(),
            $product
        );

        return redirect()
            ->route('products.index')
            ->with('success', 'Producto activado correctamente.');
    }


    // DESACTIVAR PRODUCTO
    public function deactivate(
        Request $request,
        Product $product
    ): RedirectResponse
    {
        $this->validateOwnership($request, $product);

        $this->productService->deactivate(
            $request->user(),
            $product
        );

        return redirect()
            ->route('products.index')
            ->with('success', 'Producto desactivado correctamente.');
    }


    // VALIDAR PROVEEDOR
    private function getApprovedSupplier(
        Request $request
    ): Supplier
    {
        $user = $request->user();

        abort_unless($user->isSupplier(), 403);

        $supplier = $user->supplier()->first();

        abort_unless(
            $supplier && $supplier->isApproved(),
            403
        );

        return $supplier;
    }


    // VALIDAR PROPIEDAD DEL PRODUCTO
    private function validateOwnership(
        Request $request,
        Product $product
    ): void
    {
        $supplier = $this->getApprovedSupplier($request);

        abort_unless(
            $product->supplier_id === $supplier->id,
            403
        );
    }


    // VALIDAR DATOS DEL PRODUCTO
    private function validateProduct(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:200',
            'description' => 'required|string|max:5000',
            'category' => 'required|string|max:100',
            'unit' => 'required|string|max:30',
            'base_price' => [
                'required',
                'numeric',
                'gt:0',
                'regex:/^\d{1,10}(\.\d{1,2})?$/D',
            ],
        ]);

        $data['base_price'] = (string) $data['base_price'];

        return $data;
    }
}
