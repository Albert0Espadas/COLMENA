<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class Participation extends Model
{
    // ATRIBUTOS DE ASIGNACION MASIVA
    protected $fillable = [
        'quantity',
    ];

    // CONVERSION DE TIPOS DE DATOS
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
        ];
    }

    // RELACION CON EL CLIENTE
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // RELACION CON LA OFERTA GRUPAL
    public function offer(): BelongsTo
    {
        return $this->belongsTo(GroupOffer::class, 'offer_id');
    }

    // COMPROBAR SI EL PAGO ESTA PENDIENTE
    public function isPendingPayment(): bool
    {
        return $this->status === 'pending_payment';
    }

    // COMPROBAR SI LA PARTICIPACION ESTA PAGADA
    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    // COMPROBAR SI LA PARTICIPACION ESTA CONFIRMADA
    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    // COMPROBAR SI LA PARTICIPACION ESTA CANCELADA
    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    // COMPROBAR SI LA PARTICIPACION FUE REEMBOLSADA
    public function isRefunded(): bool
    {
        return $this->status === 'refunded';
    }

    // CALCULAR EL IMPORTE TOTAL DE LA PARTICIPACION
    public function totalAmount(): string
    {
        return bcmul(
            $this->unit_price,
            (string) $this->quantity,
            2
        );
    }

        // RELACION CON EL PAGO
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    // RELACION INDIRECTA CON EL REEMBOLSO
    public function refund(): HasOneThrough
    {
        return $this->hasOneThrough(
            Refund::class,
            Payment::class
        );
    }
}