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
    // CREAR O REINTENTAR PAGO
    public function create(
        User $user,
        Participation $participation
    ): Payment
    {
        return DB::transaction(function () use ($user, $participation) {

            $user = $this->getCustomer($user);

            [$offer, $participation] = $this->lockOwnedParticipation(
                $user,
                $participation->id,
                'participation'
            );

            // VALIDAR ESTADO
            $this->validatePendingParticipation($participation);

            $this->validateOffer($offer);

            // VALIDAR DISPONIBILIDAD
            $this->validateQuantity($offer, $participation);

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

            // BUSCAR PAGO EXISTENTE
            $existingPayment = $participation->payment()
                ->lockForUpdate()
                ->first();

            if ($existingPayment) {

                // VALIDAR IMPORTE EXISTENTE
                $this->validatePaymentAmount($existingPayment, $amount);

                // DEVOLVER PAGO PENDIENTE
                if ($existingPayment->isPending()) {
                    return $existingPayment;
                }

                // REINTENTAR PAGO FALLIDO
                if ($existingPayment->isFailed()) {

                    $existingPayment->status = 'pending';
                    $existingPayment->paid_at = null;

                    $existingPayment->save();

                    return $existingPayment;
                }

                throw ValidationException::withMessages([
                    'payment' => 'La participacion ya tiene un pago registrado.',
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

            [$offer, $participation, $payment] = $this->lockOwnedPayment(
                $user,
                $payment
            );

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
            $this->validatePendingParticipation($participation);

            // VALIDAR OFERTA
            $this->validateOffer($offer);

            // EVITAR SOBREVENTAS
            $this->validateQuantity($offer, $participation);

            // VALIDAR IMPORTE
            $this->validatePaymentAmount($payment, $participation->totalAmount());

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

            [$offer, $participation, $payment] = $this->lockOwnedPayment(
                $user,
                $payment
            );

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
            $this->validatePendingParticipation($participation);

            // REGISTRAR PAGO FALLIDO
            $payment->status = 'failed';
            $payment->paid_at = null;

            $payment->save();

            return $payment;
        });
    }

    // BLOQUEAR OFERTA Y PARTICIPACION DEL CLIENTE
    private function lockOwnedParticipation(
        User $user,
        int $participationId,
        string $errorKey
    ): array
    {
        $currentParticipation = Participation::findOrFail($participationId);

        $offer = GroupOffer::query()
            ->lockForUpdate()
            ->findOrFail($currentParticipation->offer_id);

        $participation = $offer->participations()
            ->lockForUpdate()
            ->findOrFail($currentParticipation->id);

        if ($participation->user_id !== $user->id) {
            throw ValidationException::withMessages([
                $errorKey => $errorKey === 'payment'
                    ? 'Este pago no te pertenece.'
                    : 'Esta participacion no te pertenece.',
            ]);
        }

        return [$offer, $participation];
    }

    // BLOQUEAR PAGO DEL CLIENTE
    private function lockOwnedPayment(User $user, Payment $payment): array
    {
        $currentPayment = Payment::findOrFail($payment->id);

        [$offer, $participation] = $this->lockOwnedParticipation(
            $user,
            $currentPayment->participation_id,
            'payment'
        );

        $payment = $participation->payment()
            ->lockForUpdate()
            ->firstOrFail();

        return [$offer, $participation, $payment];
    }

    // VALIDAR PARTICIPACION PENDIENTE
    private function validatePendingParticipation(Participation $participation): void
    {
        if (!$participation->isPendingPayment()) {
            throw ValidationException::withMessages([
                'participation' => 'La participacion no esta pendiente de pago.',
            ]);
        }
    }

    // VALIDAR UNIDADES DISPONIBLES
    private function validateQuantity(GroupOffer $offer, Participation $participation): void
    {
        if ($participation->quantity > $offer->availableQuantity()) {
            throw ValidationException::withMessages([
                'quantity' => 'No hay suficientes unidades disponibles.',
            ]);
        }
    }

    // VALIDAR IMPORTE DEL PAGO
    private function validatePaymentAmount(Payment $payment, string $amount): void
    {
        if (bccomp($payment->amount, $amount, 2) !== 0) {
            throw ValidationException::withMessages([
                'amount' => 'El importe del pago es incorrecto.',
            ]);
        }
    }
}
