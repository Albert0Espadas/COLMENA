<?php

namespace App\Http\Controllers;

use App\Models\GroupOffer;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    // LISTAR OFERTAS DISPONIBLES
    public function index(): Response
    {
        $offers = $this->availableOffers()
            ->with([
                'product:id,supplier_id,name,description,category,unit,image_path',
                'product.supplier:id,business_name',
            ])
            ->withSum([
                'participations as purchased_quantity' => function ($query) {
                    $query->whereIn('status', ['paid', 'confirmed']);
                },
            ], 'quantity')
            ->latest()
            ->paginate(12);

        return Inertia::render('Catalog/Index', [
            'offers' => $offers,
        ]);
    }


    // MOSTRAR DETALLES DE LA OFERTA
    public function show(GroupOffer $offer): Response
    {
        $offer = $this->availableOffers()
            ->with([
                'product:id,supplier_id,name,description,category,unit,image_path',
                'product.supplier:id,business_name',
            ])
            ->findOrFail($offer->id);

        return Inertia::render('Catalog/Show', [
            'offer' => $offer,

            'metrics' => [
                'purchased_quantity' => $offer->purchasedQuantity(),
                'progress_percentage' => $offer->progressPercentage(),
                'remaining_quantity' => $offer->remainingQuantityToGoal(),
                'available_quantity' => $offer->availableQuantity(),
                'savings_per_unit' => $offer->savingsPerUnit(),
                'discount_percentage' => $offer->discountPercentage(),
                'goal_reached' => $offer->hasReachedGoal(),
            ],
        ]);
    }


    // FILTRAR OFERTAS PUBLICAS
    private function availableOffers(): Builder
    {
        return GroupOffer::query()
            ->whereIn('status', [
                'published',
                'goal_reached',
            ])
            ->whereNotNull('starts_at')
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now())
            ->whereHas('product', function ($query) {
                $query->where('is_active', true)
                    ->whereHas('supplier', function ($query) {
                        $query->where('status', 'approved');
                    });
            })
            ->whereRaw("
                group_offers.max_quantity > (
                    SELECT COALESCE(SUM(participations.quantity), 0)
                    FROM participations
                    WHERE participations.offer_id = group_offers.id
                    AND participations.status IN ('paid', 'confirmed')
                )
            ");
    }
}
