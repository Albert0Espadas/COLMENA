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

            // VALIDAR UNIDADES DISPONIBLES
            if ($quantity > $offer->availableQuantity()) {
                throw ValidationException::withMessages([
                    'quantity' => 'No hay suficientes unidades disponibles.',
                ]);
            }

            // CREAR PARTICIPACION
            $participation = $offer->participations()->make([
                'quantity' => $quantity,
            ]);

            $participation->user_id = $user->id;
            $participation->unit_price = $offer->unit_price;
            $participation->status = 'pending_payment';

            // VALIDAR LIMITE MONETARIO DEL PAGO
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


    // OBTENER OFERTA DISPONIBLE
    private function getAvailableOffer(
        GroupOffer $offer
    ): GroupOffer
    {
        $offer = GroupOffer::query()
            ->lockForUpdate()
            ->findOrFail($offer->id);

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


        // CANCELAR PARTICIPACION
    public function cancel(
        User $user,
        Participation $participation
    ): Participation
    {
        return DB::transaction(function () use ($user, $participation) {

            $user = $this->getCustomer($user);

            // OBTENER PARTICIPACION ACTUAL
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

            // VERIFICAR SI YA ESTA CANCELADA
            if ($participation->isCancelled()) {
                return $participation;
            }

            // VALIDAR ESTADO
            if (!$participation->isPendingPayment()) {
                throw ValidationException::withMessages([
                    'participation' => 'Solo puedes cancelar participaciones pendientes de pago.',
                ]);
            }

            // VERIFICAR PAGO ASOCIADO
            if ($participation->payment()->exists()) {
                throw ValidationException::withMessages([
                    'payment' => 'El pago asociado debe gestionarse antes de cancelar.',
                ]);
            }

            // CANCELAR PARTICIPACION
            $participation->status = 'cancelled';

            $participation->save();

            return $participation;
        });
    }
}

