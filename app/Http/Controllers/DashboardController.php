<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Supplier;
use App\Models\GroupOffer;
use App\Models\Participation;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    // MOSTRAR DASHBOARD SEGUN EL ROL
    public function index(Request $request): Response
    {
        $user = $request->user();

        $stats = match ($user->role) {
            'customer' => $this->customerStats($user),
            'supplier' => $this->supplierStats($user),
            'admin' => $this->adminStats(),
            default => abort(403),
        };

        return Inertia::render('Dashboard', [
            'stats' => $stats,
        ]);
    }


    // ESTADISTICAS DEL CLIENTE
    private function customerStats(User $user): array
    {
        $participations = $user->participations();

        $confirmed = $user->participations()
            ->where('status', 'confirmed');

        $savings = (clone $confirmed)
            ->join(
                'group_offers',
                'participations.offer_id',
                '=',
                'group_offers.id'
            )
            ->selectRaw("
                COALESCE(
                    SUM(
                        (group_offers.regular_price - participations.unit_price)
                        * participations.quantity
                    ),
                    0
                ) AS total
            ")
            ->first()
            ->total;

        return [
            'total_purchases' => (clone $participations)->count(),

            'pending_payments' => (clone $participations)
                ->where('status', 'pending_payment')
                ->count(),

            'paid_purchases' => (clone $participations)
                ->where('status', 'paid')
                ->count(),

            'confirmed_purchases' => (clone $confirmed)->count(),

            'refunded_purchases' => (clone $participations)
                ->where('status', 'refunded')
                ->count(),

            'total_savings' => (string) $savings,
        ];
    }


    // ESTADISTICAS DEL PROVEEDOR
    private function supplierStats(User $user): array
    {
        $supplier = $user->supplier()->first();

        abort_unless(
            $supplier && $supplier->isApproved(),
            403
        );

        $offers = $supplier->groupOffers();

        $confirmed = Participation::query()
            ->where('status', 'confirmed')
            ->whereHas('offer', function ($query) use ($supplier) {
                $query->where('status', 'completed')
                    ->whereHas('product', function ($query) use ($supplier) {
                        $query->where('supplier_id', $supplier->id);
                    });
            });

        $revenue = (clone $confirmed)
            ->selectRaw("
                COALESCE(SUM(quantity * unit_price), 0) AS total
            ")
            ->first()
            ->total;

        return [
            'business_name' => $supplier->business_name,

            'total_products' => $supplier->products()->count(),

            'active_products' => $supplier->products()
                ->where('is_active', true)
                ->count(),

            'total_offers' => (clone $offers)->count(),

            'pending_offers' => (clone $offers)
                ->where('group_offers.status', 'pending_review')
                ->count(),

            'published_offers' => (clone $offers)
                ->whereIn('group_offers.status', [
                    'published',
                    'goal_reached',
                ])
                ->where('group_offers.starts_at', '<=', now())
                ->where('group_offers.ends_at', '>', now())
                ->count(),

            'completed_offers' => (clone $offers)
                ->where('group_offers.status', 'completed')
                ->count(),

            'sold_units' => (int) (clone $confirmed)
                ->sum('quantity'),

            'total_revenue' => (string) $revenue,
        ];
    }


    // ESTADISTICAS DEL ADMINISTRADOR
    private function adminStats(): array
    {
        return [
            'total_users' => User::count(),

            'total_customers' => User::where(
                'role',
                'customer'
            )->count(),

            'approved_suppliers' => Supplier::where(
                'status',
                'approved'
            )->count(),

            'pending_suppliers' => Supplier::where(
                'status',
                'pending'
            )->count(),

            'total_offers' => GroupOffer::count(),

            'pending_offers' => GroupOffer::where(
                'status',
                'pending_review'
            )->count(),

            'completed_offers' => GroupOffer::where(
                'status',
                'completed'
            )->count(),

            'total_participations' => Participation::count(),

            'total_payments' => (string) Payment::where(
                'status',
                'paid'
            )->sum('amount'),

            'completed_refunds' => Refund::where(
                'status',
                'completed'
            )->count(),

            'total_refunds' => (string) Refund::where(
                'status',
                'completed'
            )->sum('amount'),
        ];
    }
}
