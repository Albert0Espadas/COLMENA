<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\GroupOffer;
use App\Services\GroupOfferService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class GroupOfferController extends Controller
{
    public function __construct(
        private GroupOfferService $groupOfferService
    ) {}

    // LISTAR OFERTAS PROPIAS
    public function index(Request $request): Response
    {
        $supplier = $this->getApprovedSupplier($request);

        $offers = $supplier->groupOffers()
            ->with('product')
            ->withSum([
                'participations as purchased_quantity' => function ($query) {
                    $query->whereIn('status', ['paid', 'confirmed']);
                },
            ], 'quantity')
            ->latest('group_offers.created_at')
            ->paginate(15);

        return Inertia::render('Offers/Index', [
            'offers' => $offers,
        ]);
    }


    // MOSTRAR FORMULARIO
    public function create(Request $request): Response
    {
        $supplier = $this->getApprovedSupplier($request);

        $products = $supplier->products()
            ->where('is_active', true)
            ->get(['id', 'name', 'base_price']);

        return Inertia::render('Offers/Create', [
            'products' => $products,
        ]);
    }


    // REGISTRAR OFERTA
    public function store(Request $request): RedirectResponse
    {
        $supplier = $this->getApprovedSupplier($request);

        $request->validate([
            'product_id' => 'required|integer|exists:products,id',
        ]);

        $product = $supplier->products()
            ->findOrFail($request->product_id);

        $data = $this->validateOffer($request);

        $offer = $this->groupOfferService->create(
            $request->user(),
            $product,
            $data
        );

        return redirect()
            ->route('offers.show', $offer->id)
            ->with('success', 'Oferta registrada correctamente.');
    }


    // MOSTRAR DETALLES
    public function show(
        Request $request,
        GroupOffer $offer
    ): Response
    {
        $this->validateOwnership($request, $offer);

        $offer->load([
            'product',
            'offerReviews',
        ]);

        return Inertia::render('Offers/Show', [
            'offer' => $offer,
            'metrics' => [
                'purchased_quantity' => $offer->purchasedQuantity(),
                'progress_percentage' => $offer->progressPercentage(),
                'remaining_quantity' => $offer->remainingQuantityToGoal(),
                'available_quantity' => $offer->availableQuantity(),
                'savings_per_unit' => $offer->savingsPerUnit(),
                'discount_percentage' => $offer->discountPercentage(),
            ],
        ]);
    }


    // MOSTRAR FORMULARIO DE EDICION
    public function edit(
        Request $request,
        GroupOffer $offer
    ): Response
    {
        $this->validateOwnership($request, $offer);

        abort_unless($offer->isDraft(), 403);

        $offer->load('product');

        return Inertia::render('Offers/Edit', [
            'offer' => $offer,
        ]);
    }


    // ACTUALIZAR OFERTA
    public function update(
        Request $request,
        GroupOffer $offer
    ): RedirectResponse
    {
        $this->validateOwnership($request, $offer);

        $data = $this->validateOffer($request);

        $this->groupOfferService->update(
            $request->user(),
            $offer,
            $data
        );

        return redirect()
            ->route('offers.show', $offer->id)
            ->with('success', 'Oferta actualizada correctamente.');
    }


    // ENVIAR A REVISION
    public function submit(
        Request $request,
        GroupOffer $offer
    ): RedirectResponse
    {
        $this->validateOwnership($request, $offer);

        $this->groupOfferService->submitForReview(
            $request->user(),
            $offer
        );

        return redirect()
            ->route('offers.show', $offer->id)
            ->with('success', 'Oferta enviada a revision.');
    }


    // CANCELAR OFERTA
    public function cancel(
        Request $request,
        GroupOffer $offer
    ): RedirectResponse
    {
        $this->validateOwnership($request, $offer);

        $this->groupOfferService->cancel(
            $request->user(),
            $offer
        );

        return redirect()
            ->route('offers.show', $offer->id)
            ->with('success', 'Oferta cancelada correctamente.');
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


    // VALIDAR PROPIEDAD DE LA OFERTA
    private function validateOwnership(
        Request $request,
        GroupOffer $offer
    ): void
    {
        $supplier = $this->getApprovedSupplier($request);

        abort_unless(
            $offer->product->supplier_id === $supplier->id,
            403
        );
    }


    // VALIDAR DATOS DE LA OFERTA
    private function validateOffer(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',

            'unit_price' => [
                'required',
                'numeric',
                'gt:0',
                'regex:/^\d{1,10}(\.\d{1,2})?$/D',
            ],

            'min_quantity' => [
                'required',
                'integer',
                'min:1',
                'max:2147483647',
            ],

            'max_quantity' => [
                'required',
                'integer',
                'gte:min_quantity',
                'max:2147483647',
            ],

            'ends_at' => [
                'required',
                'date',
                'after:now',
            ],
        ]);

        $data['unit_price'] = (string) $data['unit_price'];

        return $data;
    }
}
