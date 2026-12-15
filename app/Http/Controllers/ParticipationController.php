<?php

namespace App\Http\Controllers;

use App\Models\GroupOffer;
use App\Models\Participation;
use App\Services\ParticipationService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ParticipationController extends Controller
{
    public function __construct(
        private ParticipationService $participationService
    ) {}

    // LISTAR PARTICIPACIONES
    public function index(Request $request): Response
    {
        $participations = $request->user()
            ->participations()
            ->with([
                'offer.product',
                'payment.refund',
            ])
            ->latest()
            ->paginate(15);

        return Inertia::render('Participations/Index', [
            'participations' => $participations,
        ]);
    }


    // REGISTRAR PARTICIPACION
    public function store(
        Request $request,
        GroupOffer $offer
    ): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->isCustomer(), 403);

        // VALIDAR CANTIDAD
        $data = $request->validate([
            'quantity' => [
                'required',
                'integer',
                'min:1',
                'max:2147483647',
            ],
        ]);

        // REGISTRAR PARTICIPACION
        $participation = $this->participationService->create(
            $user,
            $offer,
            $data
        );

        return redirect()
            ->route('participations.show', $participation->id)
            ->with('success', 'Participacion registrada correctamente.');
    }


    // MOSTRAR PARTICIPACION
    public function show(
        Request $request,
        Participation $participation
    ): Response
    {
        $this->validateOwnership($request, $participation);

        $participation->load([
            'offer.product',
            'payment.refund',
        ]);

        return Inertia::render('Participations/Show', [
            'participation' => $participation,
            'total_amount' => $participation->totalAmount(),
        ]);
    }


    // CANCELAR PARTICIPACION
    public function cancel(
        Request $request,
        Participation $participation
    ): RedirectResponse
    {
        abort_unless($request->user()->isCustomer(), 403);

        $this->validateOwnership($request, $participation);

        $this->participationService->cancel(
            $request->user(),
            $participation
        );

        return redirect()
            ->route('participations.show', $participation->id)
            ->with('success', 'Participacion cancelada correctamente.');
    }


    // VALIDAR PROPIEDAD
    private function validateOwnership(
        Request $request,
        Participation $participation
    ): void
    {
        abort_unless(
            $participation->user_id === $request->user()->id,
            403
        );
    }
}
