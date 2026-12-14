<?php

namespace App\Services;

use App\Models\Refund;
use App\Models\Payment;
use App\Models\GroupOffer;
use App\Models\Participation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RefundService
{
    // CREAR O REINTENTAR REEMBOLSO
    public function create(
        Payment $payment,
        string $reason
    ): Refund
    {
        return DB::transaction(function () use ($payment, $reason) {

            $this->validateReason($reason);

            [$offer, $participation, $payment] =
                $this->lockPaymentContext($payment);

            $this->validateOffer($offer, $reason);

            // BUSCAR REEMBOLSO EXISTENTE
            $existingRefund = $payment->refund()
                ->lockForUpdate()
                ->first();

            if ($existingRefund) {

                // VALIDAR MOTIVO EXISTENTE
                if ($existingRefund->reason !== $reason) {
                    throw ValidationException::withMessages([
                        'refund' => 'Ya existe un reembolso con otro motivo.',
                    ]);
                }

                $this->validateAmount($existingRefund, $payment);

                // DEVOLVER REEMBOLSO COMPLETADO
                if ($existingRefund->isCompleted()) {
                    return $existingRefund;
                }
            }

            $this->validatePaidContext(
                $participation,
                $payment,
                'Solo se pueden reembolsar pagos exitosos.'
            );

            if ($existingRefund) {

                // DEVOLVER REEMBOLSO PENDIENTE
                if ($existingRefund->isPending()) {
                    return $existingRefund;
                }

                // REINTENTAR REEMBOLSO FALLIDO
                if ($existingRefund->isFailed()) {

                    $existingRefund->status = 'pending';
                    $existingRefund->refunded_at = null;

                    $existingRefund->save();

                    return $existingRefund;
                }

                throw ValidationException::withMessages([
                    'refund' => 'El estado del reembolso no es valido.',
                ]);
            }

            // CREAR REEMBOLSO
            $refund = new Refund();

            $refund->payment_id = $payment->id;
            $refund->amount = $payment->amount;
            $refund->reason = $reason;
            $refund->status = 'pending';
            $refund->refunded_at = null;

            $refund->save();

            return $refund;
        });
    }


    // CONFIRMAR REEMBOLSO SIMULADO
    public function confirm(Refund $refund): Refund
    {
        return DB::transaction(function () use ($refund) {

            [$offer, $participation, $payment, $refund] =
                $this->lockRefundContext($refund);

            // EVITAR REEMBOLSOS DUPLICADOS
            if ($refund->isCompleted()) {
                return $refund;
            }

            $this->validatePendingRefund(
                $refund,
                'El reembolso no esta pendiente.'
            );

            $this->validateOffer(
                $offer,
                $refund->reason,
                'El estado de la oferta no permite el reembolso.'
            );

            $this->validatePaidContext(
                $participation,
                $payment
            );

            $this->validateAmount($refund, $payment);

            // COMPLETAR REEMBOLSO
            $refund->status = 'completed';
            $refund->refunded_at = now();

            $refund->save();

            // ACTUALIZAR PAGO
            $payment->status = 'refunded';

            $payment->save();

            // ACTUALIZAR PARTICIPACION
            $participation->status = 'refunded';

            $participation->save();

            return $refund;
        });
    }


    // SIMULAR REEMBOLSO FALLIDO
    public function fail(Refund $refund): Refund
    {
        return DB::transaction(function () use ($refund) {

            [$offer, $participation, $payment, $refund] =
                $this->lockRefundContext($refund);

            // VERIFICAR SI YA FALLO
            if ($refund->isFailed()) {
                return $refund;
            }

            $this->validatePendingRefund(
                $refund,
                'Solo pueden fallar reembolsos pendientes.'
            );

            $this->validatePaidContext(
                $participation,
                $payment
            );

            // REGISTRAR REEMBOLSO FALLIDO
            $refund->status = 'failed';
            $refund->refunded_at = null;

            $refund->save();

            return $refund;
        });
    }


    // BLOQUEAR OFERTA, PARTICIPACION Y PAGO
    private function lockPaymentContext(Payment $payment): array
    {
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

        // BLOQUEAR PAGO
        $payment = $participation->payment()
            ->lockForUpdate()
            ->firstOrFail();

        return [$offer, $participation, $payment];
    }


    // BLOQUEAR CONTEXTO DEL REEMBOLSO
    private function lockRefundContext(Refund $refund): array
    {
        $currentRefund = Refund::findOrFail($refund->id);

        [$offer, $participation, $payment] =
            $this->lockPaymentContext($currentRefund->payment);

        // BLOQUEAR REEMBOLSO
        $refund = $payment->refund()
            ->lockForUpdate()
            ->firstOrFail();

        return [$offer, $participation, $payment, $refund];
    }


    // VALIDAR MOTIVO
    private function validateReason(string $reason): void
    {
        if (!in_array($reason, [
            'goal_not_reached',
            'offer_cancelled',
        ], true)) {
            throw ValidationException::withMessages([
                'reason' => 'El motivo del reembolso no es valido.',
            ]);
        }
    }


    // VALIDAR ESTADO DE LA OFERTA
    private function validateOffer(
        GroupOffer $offer,
        string $reason,
        string $message = 'El estado de la oferta no permite este reembolso.'
    ): void
    {
        if (
            ($reason === 'goal_not_reached' && !$offer->isExpired())
            ||
            ($reason === 'offer_cancelled' && !$offer->isCancelled())
        ) {
            throw ValidationException::withMessages([
                'offer' => $message,
            ]);
        }
    }


    // VALIDAR PAGO Y PARTICIPACION
    private function validatePaidContext(
        Participation $participation,
        Payment $payment,
        string $paymentMessage = 'El pago debe estar completado.'
    ): void
    {
        if (!$payment->isPaid()) {
            throw ValidationException::withMessages([
                'payment' => $paymentMessage,
            ]);
        }

        if (!$participation->isPaid()) {
            throw ValidationException::withMessages([
                'participation' => 'La participacion debe estar pagada.',
            ]);
        }
    }


    // VALIDAR IMPORTE DEL REEMBOLSO
    private function validateAmount(
        Refund $refund,
        Payment $payment
    ): void
    {
        if (
            bccomp(
                $refund->amount,
                $payment->amount,
                2
            ) !== 0
        ) {
            throw ValidationException::withMessages([
                'amount' => 'El importe del reembolso es incorrecto.',
            ]);
        }
    }


    // VALIDAR REEMBOLSO PENDIENTE
    private function validatePendingRefund(
        Refund $refund,
        string $message
    ): void
    {
        if (!$refund->isPending()) {
            throw ValidationException::withMessages([
                'refund' => $message,
            ]);
        }
    }
}