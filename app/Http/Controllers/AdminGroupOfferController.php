<?php

namespace App\Http\Controllers;

use App\Models\GroupOffer;
use App\Services\GroupOfferService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AdminGroupOfferController extends Controller
{
    public function __construct(
        private GroupOfferService $groupOfferService
    ) {}

    // LISTAR OFERTAS
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isAdmin(), 403);

        $filters = $request->validate([
            'status' => 'nullable|in:draft,pending_review,published,goal_reached,completed,expired,rejected,cancelled',
        ]);

        $offers = GroupOffer::query()
            ->with('product.supplier')
            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) =>
                    $query->where('status', $status)
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Offers/Index', [
            'offers' => $offers,
            'filters' => $filters,
        ]);
    }


    // MOSTRAR DETALLES
    public function show(
        Request $request,
        GroupOffer $offer
    ): Response
    {
        abort_unless($request->user()->isAdmin(), 403);

        $offer->load([
            'product.supplier',
            'offerReviews.admin:id,name',
        ]);

        return Inertia::render('Admin/Offers/Show', [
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


    // APROBAR Y PUBLICAR OFERTA
    public function approve(
        Request $request,
        GroupOffer $offer
    ): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'comments' => 'nullable|string|max:1000',
        ]);

        $this->groupOfferService->approve(
            $request->user(),
            $offer,
            $data['comments'] ?? null
        );

        return redirect()
            ->route('admin.offers.show', $offer->id)
            ->with('success', 'Oferta aprobada y publicada correctamente.');
    }


    // RECHAZAR OFERTA
    public function reject(
        Request $request,
        GroupOffer $offer
    ): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        $this->groupOfferService->reject(
            $request->user(),
            $offer,
            $data['reason']
        );

        return redirect()
            ->route('admin.offers.show', $offer->id)
            ->with('success', 'Oferta rechazada correctamente.');
    }


    // CANCELAR OFERTA
    public function cancel(
        Request $request,
        GroupOffer $offer
    ): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $this->groupOfferService->cancel(
            $request->user(),
            $offer
        );

        return redirect()
            ->route('admin.offers.show', $offer->id)
            ->with('success', 'Oferta cancelada correctamente.');
    }
}

