<?php

namespace App\Services;

use App\Models\User;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\GroupOffer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class GroupOfferService
{
    // CREAR OFERTA GRUPAL
    public function create(
        User $user,
        Product $product,
        array $data
    ): GroupOffer
    {
        return DB::transaction(function () use ($user, $product, $data) {

            $supplier = $this->getApprovedSupplier($user);

            $product = $this->getOwnedProduct($supplier, $product);

            $data = $this->validateOfferData($data);

            $regularPrice = $product->base_price;
            $unitPrice = (string) $data['unit_price'];

            $this->validateDiscount($regularPrice, $unitPrice);

            $offer = $product->groupOffers()->make($data);

            $offer->regular_price = $regularPrice;
            $offer->unit_price = $unitPrice;
            $offer->status = 'draft';
            $offer->starts_at = null;

            $offer->save();

            return $offer;
        });
    }


    // ACTUALIZAR OFERTA GRUPAL
    public function update(
        User $user,
        GroupOffer $offer,
        array $data
    ): GroupOffer
    {
        return DB::transaction(function () use ($user, $offer, $data) {

            $supplier = $this->getApprovedSupplier($user);

            $offer = $this->getOwnedOffer($supplier, $offer);

            if (!$offer->isDraft()) {
                throw ValidationException::withMessages([
                    'offer' => 'Solo se pueden modificar ofertas en borrador.',
                ]);
            }

            $values = array_replace([
                'title' => $offer->title,
                'unit_price' => $offer->unit_price,
                'min_quantity' => $offer->min_quantity,
                'max_quantity' => $offer->max_quantity,
                'ends_at' => $offer->ends_at->toDateTimeString(),
            ], $data);

            $values = $this->validateOfferData($values);

            $this->validateDiscount(
                $offer->regular_price,
                (string) $values['unit_price']
            );

            $offer->fill($values);

            $offer->save();

            return $offer;
        });
    }


    // ENVIAR OFERTA A REVISION
    public function submitForReview(
        User $user,
        GroupOffer $offer
    ): GroupOffer
    {
        return DB::transaction(function () use ($user, $offer) {

            $supplier = $this->getApprovedSupplier($user);

            $offer = $this->getOwnedOffer($supplier, $offer);

            if (!$offer->isDraft()) {
                throw ValidationException::withMessages([
                    'offer' => 'Solo se pueden enviar ofertas en borrador.',
                ]);
            }

            if ($offer->hasEnded()) {
                throw ValidationException::withMessages([
                    'ends_at' => 'La fecha limite de la oferta ha vencido.',
                ]);
            }

            $offer->status = 'pending_review';

            $offer->save();

            return $offer;
        });
    }


    // APROBAR Y PUBLICAR OFERTA
    public function approve(
        User $admin,
        GroupOffer $offer,
        ?string $comments = null
    ): GroupOffer
    {
        return DB::transaction(function () use ($admin, $offer, $comments) {

            $admin = $this->getAdmin($admin);

            $offer = $this->getOfferForReview($offer);

            // VALIDAR FECHA DE PUBLICACION
            $startsAt = now();

            if ($offer->ends_at->lte($startsAt)) {
                throw ValidationException::withMessages([
                    'ends_at' => 'No se puede aprobar una oferta vencida.',
                ]);
            }

            // VALIDAR DESCUENTO
            $this->validateDiscount(
                $offer->regular_price,
                $offer->unit_price
            );

            // REGISTRAR REVISION ADMINISTRATIVA
            $review = $offer->offerReviews()->make([
                'decision' => 'approved',
                'comments' => $comments,
            ]);

            $review->admin_id = $admin->id;

            $review->save();

            // PUBLICAR OFERTA
            $offer->status = 'published';
            $offer->starts_at = $startsAt;

            $offer->save();

            return $offer;
        });
    }


    // OBTENER PROVEEDOR APROBADO
    private function getApprovedSupplier(User $user): Supplier
    {
        $user = User::query()
            ->lockForUpdate()
            ->findOrFail($user->id);

        if (!$user->isSupplier()) {
            throw ValidationException::withMessages([
                'user' => 'Solo los proveedores pueden gestionar ofertas.',
            ]);
        }

        $supplier = $user->supplier()
            ->lockForUpdate()
            ->first();

        if (!$supplier || !$supplier->isApproved()) {
            throw ValidationException::withMessages([
                'supplier' => 'El proveedor debe estar aprobado.',
            ]);
        }

        return $supplier;
    }


    // OBTENER PRODUCTO DEL PROVEEDOR
    private function getOwnedProduct(
        Supplier $supplier,
        Product $product
    ): Product
    {
        $product = Product::query()
            ->lockForUpdate()
            ->findOrFail($product->id);

        if ($product->supplier_id !== $supplier->id) {
            throw ValidationException::withMessages([
                'product' => 'Este producto no pertenece a tu negocio.',
            ]);
        }

        if (!$product->isActive()) {
            throw ValidationException::withMessages([
                'product' => 'El producto debe estar activo.',
            ]);
        }

        return $product;
    }


    // OBTENER OFERTA DEL PROVEEDOR
    private function getOwnedOffer(
        Supplier $supplier,
        GroupOffer $offer
    ): GroupOffer
    {
        $currentOffer = GroupOffer::findOrFail($offer->id);

        $product = $this->getOwnedProduct(
            $supplier,
            $currentOffer->product
        );

        return $product->groupOffers()
            ->lockForUpdate()
            ->findOrFail($currentOffer->id);
    }


    // VALIDAR INFORMACION DE LA OFERTA
    private function validateOfferData(array $data): array
    {
        return Validator::make($data, [

            'title' => [
                'required',
                'string',
                'max:200',
            ],

            'unit_price' => [
                'required',
                'regex:/^\d{1,10}(\.\d{1,2})?$/D',
            ],

            'min_quantity' => [
                'required',
                'integer',
                'min:1',
                'max:2147483647',
            ],

            'max_quantity' => [
                'required',
                'integer',
                'gte:min_quantity',
                'max:2147483647',
            ],

            'ends_at' => [
                'required',
                'date',
                'after:now',
            ],

        ])->validate();
    }


    // VALIDAR DESCUENTO
    private function validateDiscount(
        string $regularPrice,
        string $unitPrice
    ): void
    {
        if (
            bccomp($unitPrice, '0.00', 2) <= 0
            || bccomp($unitPrice, $regularPrice, 2) >= 0
        ) {
            throw ValidationException::withMessages([
                'unit_price' => 'El precio grupal debe ser positivo y menor al precio normal.',
            ]);
        }
    }


    // VALIDAR ADMINISTRADOR
    private function getAdmin(User $admin): User
    {
        $admin = User::findOrFail($admin->id);

        if (!$admin->isAdmin()) {
            throw ValidationException::withMessages([
                'admin' => 'No tienes permisos para revisar ofertas.',
            ]);
        }

        return $admin;
    }


    // OBTENER OFERTA PENDIENTE DE REVISION
    private function getOfferForReview(
        GroupOffer $offer
    ): GroupOffer
    {
        $currentOffer = GroupOffer::findOrFail($offer->id);

        $owner = $currentOffer->product->supplier->user;

        $supplier = $this->getApprovedSupplier($owner);

        $offer = $this->getOwnedOffer($supplier, $currentOffer);

        if (!$offer->isPendingReview()) {
            throw ValidationException::withMessages([
                'offer' => 'La oferta no esta pendiente de revision.',
            ]);
        }

        return $offer;
    }

    // RECHAZAR OFERTA GRUPAL
    public function reject(
        User $admin,
        GroupOffer $offer,
        string $reason
    ): GroupOffer
    {
        return DB::transaction(function () use ($admin, $offer, $reason) {

            // VALIDAR ADMINISTRADOR
            $admin = $this->getAdmin($admin);

            // VALIDAR MOTIVO
            $reason = trim($reason);

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => 'El motivo del rechazo es obligatorio.',
                ]);
            }

            // OBTENER OFERTA PENDIENTE
            $offer = $this->getOfferForReview($offer);

            // REGISTRAR REVISION
            $review = $offer->offerReviews()->make([
                'decision' => 'rejected',
                'comments' => $reason,
            ]);

            $review->admin_id = $admin->id;

            $review->save();

            // RECHAZAR OFERTA
            $offer->status = 'rejected';

            $offer->save();

            return $offer;
        });
    }

    // CANCELAR OFERTA GRUPAL
    public function cancel(
        User $user,
        GroupOffer $offer
    ): GroupOffer
    {
        return DB::transaction(function () use ($user, $offer) {

            // BLOQUEAR USUARIO Y VALIDAR PERMISOS
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $isAdmin = $user->isAdmin();

            if ($isAdmin) {
                $offer = GroupOffer::query()
                    ->lockForUpdate()
                    ->findOrFail($offer->id);
            } else {
                $supplier = $this->getApprovedSupplier($user);
                $offer = $this->getOwnedOffer($supplier, $offer);
            }

            // EVITAR CANCELACIONES DUPLICADAS
            if ($offer->isCancelled()) {
                return $offer;
            }

            // VALIDAR ESTADOS PERMITIDOS
            if (!in_array($offer->status, [
                'draft',
                'pending_review',
                'published',
                'goal_reached',
            ], true)) {
                throw ValidationException::withMessages([
                    'offer' => 'La oferta no se puede cancelar en su estado actual.',
                ]);
            }

            // PROTEGER COMPRADORES
            if (!$isAdmin && (
                $offer->isGoalReached()
                || $offer->participations()->whereIn('status', ['paid', 'confirmed'])->exists()
                || $offer->participations()->whereHas('payment', function ($query) {
                    $query->where('status', 'paid');
                })->exists()
            )) {
                throw ValidationException::withMessages([
                    'offer' => 'Solo el administrador puede cancelar esta oferta.',
                ]);
            }

            // BLOQUEAR PARTICIPACIONES
            $participations = $offer->participations()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // CANCELAR OFERTA ANTES DE REEMBOLSAR
            $offer->status = 'cancelled';
            $offer->save();

            $this->settleParticipations($participations, 'offer_cancelled', $isAdmin);

            return $offer;
        });
    }

    // EVALUAR META COLECTIVA
    public function evaluateGoal(GroupOffer $offer): GroupOffer
    {
        return DB::transaction(function () use ($offer) {

            // BLOQUEAR OFERTA
            $offer = GroupOffer::query()
                ->lockForUpdate()
                ->findOrFail($offer->id);

            // VALIDAR ESTADOS PERMITIDOS
            if (!$offer->isPublished() && !$offer->isGoalReached()) {
                return $offer;
            }

            // VERIFICAR SI LA META YA FUE ALCANZADA
            if ($offer->isGoalReached()) {
                return $offer;
            }

            // EVALUAR META COLECTIVA
            if ($offer->hasReachedGoal()) {

                $offer->status = 'goal_reached';

                $offer->save();
            }

            return $offer;
        });
    }

    // CERRAR OFERTA GRUPAL
    public function close(GroupOffer $offer): GroupOffer
    {
        return DB::transaction(function () use ($offer) {

            // BLOQUEAR OFERTA
            $offer = GroupOffer::query()
                ->lockForUpdate()
                ->findOrFail($offer->id);

            // VALIDAR ESTADO
            if (!$offer->isPublished() && !$offer->isGoalReached()) {
                return $offer;
            }

            // VALIDAR CONDICIONES DE CIERRE
            if (!$offer->hasEnded() && !$offer->isSoldOut()) {
                return $offer;
            }

            // EVALUAR RESULTADO ANTES DE MODIFICAR PARTICIPACIONES
            $goalReached = $offer->hasReachedGoal();

            if (!$goalReached) {
                $offer->status = 'expired';
                $offer->save();
            }

            // BLOQUEAR PARTICIPACIONES
            $participations = $offer->participations()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $this->settleParticipations(
                $participations,
                $goalReached ? null : 'goal_not_reached'
            );

            // COMPLETAR OFERTA EXITOSA
            if ($goalReached) {
                $offer->status = 'completed';
                $offer->save();
            }

            return $offer;
        });
    }


    // GESTIONAR PARTICIPACIONES AL CERRAR O CANCELAR
    private function settleParticipations(
        \Illuminate\Database\Eloquent\Collection $participations,
        ?string $refundReason,
        bool $isAdmin = false
    ): void
    {
        $isCancellation = $refundReason === 'offer_cancelled';
        $refundService = new RefundService();

        foreach ($participations as $participation) {

            // BLOQUEAR PAGO ASOCIADO
            $payment = $participation->payment()
                ->lockForUpdate()
                ->first();

            // GESTIONAR PARTICIPACION PAGADA
            if ($participation->isPaid()) {
                if (($isCancellation && !$isAdmin) || !$payment || !$payment->isPaid()) {
                    throw ValidationException::withMessages([
                        'payment' => $isCancellation
                            ? 'No se puede reembolsar esta participacion.'
                            : 'La participacion no tiene un pago exitoso.',
                    ]);
                }

                if ($refundReason === null) {
                    $participation->status = 'confirmed';
                    $participation->save();
                } else {
                    $refund = $refundService->create($payment, $refundReason);
                    $refundService->confirm($refund);
                }

                continue;
            }

            // CANCELAR PARTICIPACION PENDIENTE
            if ($participation->isPendingPayment()) {
                if ($payment) {
                    if (!$payment->isPending() && !$payment->isFailed()) {
                        throw ValidationException::withMessages([
                            'payment' => $isCancellation
                                ? 'El estado del pago no permite cancelar la oferta.'
                                : 'El estado del pago no permite cerrar la oferta.',
                        ]);
                    }

                    if ($payment->isPending()) {
                        $payment->status = 'failed';
                        $payment->paid_at = null;
                        $payment->save();
                    }
                }

                $participation->status = 'cancelled';
                $participation->save();

                continue;
            }

            // CONSERVAR PARTICIPACIONES CANCELADAS
            if ($participation->isCancelled() && (!$payment || $payment->isFailed())) {
                continue;
            }

            throw ValidationException::withMessages([
                'participation' => $isCancellation
                    ? 'La participacion tiene un estado inesperado para la cancelacion.'
                    : 'La participacion tiene un estado inesperado para el cierre.',
            ]);
        }
    }
}
