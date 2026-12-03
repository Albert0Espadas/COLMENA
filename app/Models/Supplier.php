<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Supplier extends Model
{
    // asignacion de atributos 
    protected $fillable = [
        'business_name',
        'phone',
        'description',
        'address',
        'logo_path',
    ];

        // convercion de datos 
    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function suppplier(): HasOne
    {
        return $this->hasOne(Supllier::class);
    }

    
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::Class);
    } 

        // relacion con el damin r
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function products(): HasMany
    {
        return $this->hasMany(product::class);
    }

        // relacion ofertas grupales 
    public function groupOffers(): HasManyThrough
    {
        return $this->hasManyThrough(
            GroupOffer::class,
            Product::class
        );
    }

        // compra pendiente 
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
    
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }    
}