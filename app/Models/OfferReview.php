<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfferReview extends Model
{
    // ATRIBUTOS DE ASIGNACION MASIVA
    protected $fillable = [
        'decision',
        'comments',
    ];

    // RELACION CON LA OFERTA GRUPAL
    public function offer(): BelongsTo
    {
        return $this->belongsTo(GroupOffer::class, 'offer_id');
    }

    // RELACION CON EL ADMINISTRADOR
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    // COMPROBAR SI LA REVISION ES FAVORABLE
    public function isApproved(): bool
    {
        return $this->decision === 'approved';
    }

    // COMPROBAR SI LA REVISION FUE RECHAZADA
    public function isRejected(): bool
    {
        return $this->decision === 'rejected';
    }
}