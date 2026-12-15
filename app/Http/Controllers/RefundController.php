<?php

namespace App\Http\Controllers;

use App\Models\Refund;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RefundController extends Controller
{
    // LISTAR REEMBOLSOS PROPIOS
    public function index(Request $request): Response
    {
        $user = $request->user();

        $refunds = Refund::query()
            ->whereHas('payment.participation', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->with([
                'payment.participation.offer.product',
            ])
            ->latest()
            ->paginate(15);

        return Inertia::render('Refunds/Index', [
            'refunds' => $refunds,
        ]);
    }


    // MOSTRAR REEMBOLSO
    public function show(
        Request $request,
        Refund $refund
    ): Response
    {
        $refund->load([
            'payment.participation.offer.product',
        ]);

        abort_unless(
            $refund->payment->participation->user_id === $request->user()->id,
            403
        );

        return Inertia::render('Refunds/Show', [
            'refund' => $refund,
        ]);
    }
}
