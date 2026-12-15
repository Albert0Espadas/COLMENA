<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Participation;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function __construct(
        private PaymentService $paymentService
    ) {}

    // CREAR O REINTENTAR PAGO
    public function store(
        Request $request,
        Participation $participation
    ): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->isCustomer(), 403);

        abort_unless(
            $participation->user_id === $user->id,
            403
        );

        $payment = $this->paymentService->create(
            $user,
            $participation
        );

        return redirect()
            ->route('payments.show', $payment->id)
            ->with('success', 'Pago preparado correctamente.');
    }


    // MOSTRAR PAGO
    public function show(
        Request $request,
        Payment $payment
    ): Response
    {
        $this->validateOwnership($request, $payment);

        $payment->load([
            'participation.offer.product',
            'refund',
        ]);

        return Inertia::render('Payments/Show', [
            'payment' => $payment,
        ]);
    }


    // CONFIRMAR PAGO SIMULADO
    public function confirm(
        Request $request,
        Payment $payment
    ): RedirectResponse
    {
        abort_unless($request->user()->isCustomer(), 403);

        $this->validateOwnership($request, $payment);

        $this->paymentService->confirm(
            $request->user(),
            $payment
        );

        return redirect()
            ->route('participations.show', $payment->participation_id)
            ->with('success', 'Pago simulado confirmado correctamente.');
    }


    // SIMULAR PAGO FALLIDO
    public function fail(
        Request $request,
        Payment $payment
    ): RedirectResponse
    {
        abort_unless($request->user()->isCustomer(), 403);

        $this->validateOwnership($request, $payment);

        $this->paymentService->fail(
            $request->user(),
            $payment
        );

        return redirect()
            ->route('payments.show', $payment->id)
            ->with('error', 'El pago simulado ha fallado.');
    }


    // VALIDAR PROPIEDAD DEL PAGO
    private function validateOwnership(
        Request $request,
        Payment $payment
    ): void
    {
        abort_unless(
            $payment->participation->user_id === $request->user()->id,
            403
        );
    }
}
