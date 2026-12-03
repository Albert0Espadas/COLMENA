<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    // PROTEGER LOS ATRIBUTOS DE ASIGNACION MASIVA
    protected $guarded = ['*'];

    // CONVERSION DE TIPOS DE DATOS
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'refunded_at' => 'datetime',
        ];
    }

    // RELACION CON EL PAGO
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    // COMPROBAR SI EL REEMBOLSO ESTA PENDIENTE
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    // COMPROBAR SI EL REEMBOLSO FUE COMPLETADO
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    // COMPROBAR SI EL REEMBOLSO FALLO
    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    // COMPROBAR SI NO SE ALCANZO LA META
    public function isGoalNotReached(): bool
    {
        return $this->reason === 'goal_not_reached';
    }

    // COMPROBAR SI LA OFERTA FUE CANCELADA
    public function isOfferCancelled(): bool
    {
        return $this->reason === 'offer_cancelled';
    }

    
}
