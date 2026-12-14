<?php

namespace App\Services;

use App\Models\User;
use App\Models\GroupOffer;
use App\Models\Participation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ParticipationService
{
    // CREAR PARTICIPACION
    public function create(
        User $user,
        GroupOffer $offer,
        array $data
    ): Participation
    {
        return DB::transaction(function () use ($user, $offer, $data) {

            $user = $this->getCustomer($user);

            $offer = $this->getAvailableOffer($offer);

            // VALIDAR CANTIDAD
            $data = Validator::make($data, [
                'quantity' => [
                    'required',
                    'integer',
                    'min:1',
                    'max:2147483647',
                ],
            ])->validate();

            $quantity = (int) $data['quantity'];

            $this->validateQuantity($offer, $quantity);

            // CREAR PARTICIPACION
            $participation = $offer->participations()->make([
                'quantity' => $quantity,
            ]);

            $participation->user_id = $user->id;
            $participation->unit_price = $offer->unit_price;
            $participation->status = 'pending_payment';

            // VALIDAR IMPORTE
            $this->validateAmount($participation);

            $participation->save();

            return $participation;
        });
    }


    // CANCELAR PARTICIPACION
    public function cancel(
        User $user,
        Participation $participation
    ): Participation
    {
        return DB::transaction(function () use ($user, $participation) {

            $user = $this->getCustomer($user);

            $participation = $this->lockOwnedParticipation(
                $user,
                $participation
            );

            // EVITAR CANCELACIONES DUPLICADAS
            if ($participation->isCancelled()) {
                return $participation;
            }

            // VALIDAR ESTADO
            if (!$participation->isPendingPayment()) {
                throw ValidationException::withMessages([
                    'participation' => 'Solo puedes cancelar participaciones pendientes de pago.',
                ]);
            }

            // GESTIONAR PAGO ASOCIADO
            $this->cancelPendingPayment($participation);

            // CANCELAR PARTICIPACION
            $participation->status = 'cancelled';

            $participation->save();

            return $participation;
        });
    }


    // OBTENER Y VALIDAR CLIENTE
    private function getCustomer(User $user): User
    {
        $user = User::query()
            ->lockForUpdate()
            ->findOrFail($user->id);

        if (!$user->isCustomer()) {
            throw ValidationException::withMessages([
                'user' => 'Solo los clientes pueden participar en ofertas.',
            ]);
        }

        return $user;
    }


    // BLOQUEAR OFERTA
    private function lockOffer(GroupOffer $offer): GroupOffer
    {
        return GroupOffer::query()
            ->lockForUpdate()
            ->findOrFail($offer->id);
    }


    // OBTENER OFERTA DISPONIBLE
    private function getAvailableOffer(
        GroupOffer $offer
    ): GroupOffer
    {
        $offer = $this->lockOffer($offer);

        // VALIDAR ESTADO
        if (!$offer->isPublished() && !$offer->isGoalReached()) {
            throw ValidationException::withMessages([
                'offer' => 'La oferta no esta disponible para compras.',
            ]);
        }

        // VALIDAR FECHA DE INICIO
        if (!$offer->hasStarted()) {
            throw ValidationException::withMessages([
                'offer' => 'La oferta todavia no ha iniciado.',
            ]);
        }

        // VALIDAR FECHA LIMITE
        if ($offer->hasEnded()) {
            throw ValidationException::withMessages([
                'offer' => 'La oferta ha finalizado.',
            ]);
        }

        return $offer;
    }


    // BLOQUEAR Y VALIDAR PARTICIPACION
    private function lockOwnedParticipation(
        User $user,
        Participation $participation
    ): Participation
    {
        $currentParticipation = Participation::findOrFail(
            $participation->id
        );

        // BLOQUEAR OFERTA
        $offer = $this->lockOffer(
            $currentParticipation->offer
        );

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

        return $participation;
    }


    // VALIDAR UNIDADES DISPONIBLES
    private function validateQuantity(
        GroupOffer $offer,
        int $quantity
    ): void
    {
        if ($quantity > $offer->availableQuantity()) {
            throw ValidationException::withMessages([
                'quantity' => 'No hay suficientes unidades disponibles.',
            ]);
        }
    }


    // VALIDAR LIMITE MONETARIO
    private function validateAmount(
        Participation $participation
    ): void
    {
        if (
            bccomp(
                $participation->totalAmount(),
                '9999999999.99',
                2
            ) > 0
        ) {
            throw ValidationException::withMessages([
                'quantity' => 'El importe total supera el limite permitido.',
            ]);
        }
    }


    // CANCELAR PAGO PENDIENTE
    private function cancelPendingPayment(
        Participation $participation
    ): void
    {
        $payment = $participation->payment()
            ->lockForUpdate()
            ->first();

        if (!$payment) {
            return;
        }

        // VALIDAR ESTADO DEL PAGO
        if (!$payment->isPending() && !$payment->isFailed()) {
            throw ValidationException::withMessages([
                'payment' => 'El pago asociado no permite cancelar la participacion.',
            ]);
        }

        // FINALIZAR PAGO PENDIENTE
        if ($payment->isPending()) {

            $payment->status = 'failed';
            $payment->paid_at = null;

            $payment->save();
        }
    }
}