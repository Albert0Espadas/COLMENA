<?php

namespace App\Services;

use App\Models\User;
use App\Models\GroupOffer;
use App\Models\Participation;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    // CREAR PAGO
    public function create(
        User $user,
        Participation $participation
    ): Payment
    {
        return DB::transaction(function () use ($user, $participation) {

            $user = $this->getCustomer($user);

            $currentParticipation = Participation::findOrFail(
                $participation->id
            );

            // BLOQUEAR OFERTA
            $offer = GroupOffer::query()
                ->lockForUpdate()
                ->findOrFail($currentParticipation->offer_id);

            // BLOQUEAR PARTICIPACION
            $participation = $offer->participations()
                ->lockForUpdate()
                ->findOrFail($currentParticipation->id);

            // VALIDAR PROPIEDAD
            if ($participation->user_id !== $user->id) {
                throw ValidationException::withMessages([
                    'participation' => 'Esta participacion no te pertenece.',
                ]);
            }

            // VALIDAR ESTADO
            if (!$participation->isPendingPayment()) {
                throw ValidationException::withMessages([
                    'participation' => 'La participacion no esta pendiente de pago.',
                ]);
            }

            $this->validateOffer($offer);

            // VALIDAR DISPONIBILIDAD
            if ($participation->quantity > $offer->availableQuantity()) {
                throw ValidationException::withMessages([
                    'quantity' => 'No hay suficientes unidades disponibles.',
                ]);
            }

            // EVITAR PAGOS DUPLICADOS
            $existingPayment = $participation->payment()
                ->lockForUpdate()
                ->first();

            if ($existingPayment) {

                if ($existingPayment->isPending()) {
                    return $existingPayment;
                }

                throw ValidationException::withMessages([
                    'payment' => 'La participacion ya tiene un pago registrado.',
                ]);
            }

            // CALCULAR IMPORTE
            $amount = $participation->totalAmount();

            if (
                bccomp($amount, '0.00', 2) <= 0
                || bccomp($amount, '9999999999.99', 2) > 0
            ) {
                throw ValidationException::withMessages([
                    'amount' => 'El importe del pago no es valido.',
                ]);
            }

            // CREAR PAGO PENDIENTE
            $payment = new Payment();

            $payment->participation_id = $participation->id;
            $payment->amount = $amount;
            $payment->status = 'pending';
            $payment->paid_at = null;

            $payment->save();

            return $payment;
        });
    }


    // VALIDAR CLIENTE
    private function getCustomer(User $user): User
    {
        $user = User::query()
            ->lockForUpdate()
            ->findOrFail($user->id);

        if (!$user->isCustomer()) {
            throw ValidationException::withMessages([
                'user' => 'Solo los clientes pueden realizar pagos.',
            ]);
        }

        return $user;
    }


    // VALIDAR DISPONIBILIDAD DE LA OFERTA
    private function validateOffer(GroupOffer $offer): void
    {
        if (!$offer->isPublished() && !$offer->isGoalReached()) {
            throw ValidationException::withMessages([
                'offer' => 'La oferta no esta disponible.',
            ]);
        }

        if (!$offer->hasStarted()) {
            throw ValidationException::withMessages([
                'offer' => 'La oferta todavia no ha iniciado.',
            ]);
        }

        if ($offer->hasEnded()) {
            throw ValidationException::withMessages([
                'offer' => 'La oferta ha finalizado.',
            ]);
        }
    }

    // CONFIRMAR PAGO SIMULADO
    public function confirm(User $user, Payment $payment): Payment
    {
        return DB::transaction(function () use ($user, $payment) {

            $user = $this->getCustomer($user);

            $currentPayment = Payment::findOrFail($payment->id);

            $currentParticipation = $currentPayment->participation;

            // BLOQUEAR OFERTA
            $offer = GroupOffer::query()
                ->lockForUpdate()
                ->findOrFail($currentParticipation->offer_id);

            // BLOQUEAR PARTICIPACION
            $participation = $offer->participations()
                ->lockForUpdate()
                ->findOrFail($currentParticipation->id);

            // VALIDAR PROPIEDAD
            if ($participation->user_id !== $user->id) {
                throw ValidationException::withMessages([
                    'payment' => 'Este pago no te pertenece.',
                ]);
            }

            // BLOQUEAR PAGO
            $payment = $participation->payment()
                ->lockForUpdate()
                ->firstOrFail();

            // EVITAR CONFIRMACIONES DUPLICADAS
            if ($payment->isPaid()) {
                return $payment;
            }

            // VALIDAR ESTADO DEL PAGO
            if (!$payment->isPending()) {
                throw ValidationException::withMessages([
                    'payment' => 'El pago no esta pendiente.',
                ]);
            }

            // VALIDAR PARTICIPACION
            if (!$participation->isPendingPayment()) {
                throw ValidationException::withMessages([
                    'participation' => 'La participacion no esta pendiente de pago.',
                ]);
            }

            // VALIDAR OFERTA
            $this->validateOffer($offer);

            // EVITAR SOBREVENTAS
            if ($participation->quantity > $offer->availableQuantity()) {
                throw ValidationException::withMessages([
                    'quantity' => 'No hay suficientes unidades disponibles.',
                ]);
            }

            // VALIDAR IMPORTE
            if (
                bccomp(
                    $payment->amount,
                    $participation->totalAmount(),
                    2
                ) !== 0
            ) {
                throw ValidationException::withMessages([
                    'amount' => 'El importe del pago es incorrecto.',
                ]);
            }

            // CONFIRMAR PAGO
            $payment->status = 'paid';
            $payment->paid_at = now();

            $payment->save();

            // ACTUALIZAR PARTICIPACION
            $participation->status = 'paid';

            $participation->save();

            // EVALUAR META COLECTIVA
            $groupOfferService = new GroupOfferService();

            $groupOfferService->evaluateGoal($offer);

            return $payment;
        });
    }

    // SIMULAR PAGO FALLIDO
    public function fail(User $user, Payment $payment): Payment
    {
        return DB::transaction(function () use ($user, $payment) {

            $user = $this->getCustomer($user);

            $currentPayment = Payment::findOrFail($payment->id);

            $currentParticipation = $currentPayment->participation;

            // BLOQUEAR OFERTA
            $offer = GroupOffer::query()
                ->lockForUpdate()
                ->findOrFail($currentParticipation->offer_id);

            // BLOQUEAR PARTICIPACION
            $participation = $offer->participations()
                ->lockForUpdate()
                ->findOrFail($currentParticipation->id);

            // VALIDAR PROPIEDAD
            if ($participation->user_id !== $user->id) {
                throw ValidationException::withMessages([
                    'payment' => 'Este pago no te pertenece.',
                ]);
            }

            // BLOQUEAR PAGO
            $payment = $participation->payment()
                ->lockForUpdate()
                ->firstOrFail();

            // VERIFICAR SI YA FALLO
            if ($payment->isFailed()) {
                return $payment;
            }

            // VALIDAR ESTADO DEL PAGO
            if (!$payment->isPending()) {
                throw ValidationException::withMessages([
                    'payment' => 'Solo pueden fallar pagos pendientes.',
                ]);
            }

            // VALIDAR PARTICIPACION
            if (!$participation->isPendingPayment()) {
                throw ValidationException::withMessages([
                    'participation' => 'La participacion no esta pendiente de pago.',
                ]);
            }

            // REGISTRAR PAGO FALLIDO
            $payment->status = 'failed';
            $payment->paid_at = null;

            $payment->save();

            return $payment;
        });
    }
}

    
