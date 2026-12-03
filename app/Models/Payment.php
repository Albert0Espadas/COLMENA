<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    // PROTEGER LOS ATRIBUTOS DE ASIGNACION MASIVA
    protected $guarded = ['*'];

    // CONVERSION DE TIPOS DE DATOS
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    // RELACION CON LA PARTICIPACION
    public function participation(): BelongsTo
    {
        return $this->belongsTo(Participation::class);
    }

    // RELACION CON EL REEMBOLSO
    public function refund(): HasOne
    {
        return $this->hasOne(Refund::class);
    }

    // COMPROBAR SI EL PAGO ESTA PENDIENTE
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    // COMPROBAR SI EL PAGO FUE EXITOSO
    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    // COMPROBAR SI EL PAGO FALLO
    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    // COMPROBAR SI EL PAGO FUE REEMBOLSADO
    public function isRefunded(): bool
    {
        return $this->status === 'refunded';
    }


}