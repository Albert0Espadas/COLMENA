<?php

namespace App\Services;

use App\Models\Refund;
use App\Models\Payment;
use App\Models\GroupOffer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RefundService
{
    // CREAR REEMBOLSO
    public function create(
        Payment $payment,
        string $reason
    ): Refund
    {
        return DB::transaction(function () use ($payment, $reason) {

            // VALIDAR MOTIVO
            if (!in_array($reason, [
                'goal_not_reached',
                'offer_cancelled',
            ], true)) {
                throw ValidationException::withMessages([
                    'reason' => 'El motivo del reembolso no es valido.',
                ]);
            }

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

            // VALIDAR ESTADO DE LA OFERTA
            if (
                ($reason === 'goal_not_reached' && !$offer->isExpired())
                ||
                ($reason === 'offer_cancelled' && !$offer->isCancelled())
            ) {
                throw ValidationException::withMessages([
                    'offer' => 'El estado de la oferta no permite este reembolso.',
                ]);
            }

            // EVITAR REEMBOLSOS DUPLICADOS
            $existingRefund = $payment->refund()
                ->lockForUpdate()
                ->first();

            if ($existingRefund) {

                if ($existingRefund->reason !== $reason) {
                    throw ValidationException::withMessages([
                        'refund' => 'Ya existe un reembolso con otro motivo.',
                    ]);
                }

                return $existingRefund;
            }

            // VALIDAR PAGO
            if (!$payment->isPaid()) {
                throw ValidationException::withMessages([
                    'payment' => 'Solo se pueden reembolsar pagos exitosos.',
                ]);
            }

            // VALIDAR PARTICIPACION
            if (!$participation->isPaid()) {
                throw ValidationException::withMessages([
                    'participation' => 'La participacion debe estar pagada.',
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

                $currentRefund = Refund::findOrFail($refund->id);

                $currentPayment = $currentRefund->payment;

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

                // BLOQUEAR REEMBOLSO
                $refund = $payment->refund()
                    ->lockForUpdate()
                    ->firstOrFail();

                // EVITAR REEMBOLSOS DUPLICADOS
                if ($refund->isCompleted()) {
                    return $refund;
                }

                // VALIDAR ESTADO DEL REEMBOLSO
                if (!$refund->isPending()) {
                    throw ValidationException::withMessages([
                        'refund' => 'El reembolso no esta pendiente.',
                    ]);
                }

                // VALIDAR ESTADO DE LA OFERTA
                if (
                    ($refund->isGoalNotReached() && !$offer->isExpired())
                    ||
                    ($refund->isOfferCancelled() && !$offer->isCancelled())
                ) {
                    throw ValidationException::withMessages([
                        'offer' => 'El estado de la oferta no permite el reembolso.',
                    ]);
                }

                // VALIDAR PAGO
                if (!$payment->isPaid()) {
                    throw ValidationException::withMessages([
                        'payment' => 'El pago debe estar completado.',
                    ]);
                }

                // VALIDAR PARTICIPACION
                if (!$participation->isPaid()) {
                    throw ValidationException::withMessages([
                        'participation' => 'La participacion debe estar pagada.',
                    ]);
                }

                // VALIDAR IMPORTE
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

                $currentRefund = Refund::findOrFail($refund->id);

                $currentPayment = $currentRefund->payment;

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

                // BLOQUEAR REEMBOLSO
                $refund = $payment->refund()
                    ->lockForUpdate()
                    ->firstOrFail();

                // VERIFICAR SI YA FALLO
                if ($refund->isFailed()) {
                    return $refund;
                }

                // VALIDAR ESTADO DEL REEMBOLSO
                if (!$refund->isPending()) {
                    throw ValidationException::withMessages([
                        'refund' => 'Solo pueden fallar reembolsos pendientes.',
                    ]);
                }

                // VALIDAR PAGO
                if (!$payment->isPaid()) {
                    throw ValidationException::withMessages([
                        'payment' => 'El pago debe estar completado.',
                    ]);
                }

                // VALIDAR PARTICIPACION
                if (!$participation->isPaid()) {
                    throw ValidationException::withMessages([
                        'participation' => 'La participacion debe estar pagada.',
                    ]);
                }

                // REGISTRAR REEMBOLSO FALLIDO
                $refund->status = 'failed';
                $refund->refunded_at = null;

                $refund->save();

                return $refund;
            });
        }
        
}