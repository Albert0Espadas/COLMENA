<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    // ATRIBUTOS DE ASIGNACION MASIVA
    protected $fillable = [
        'name',
        'description',
        'category',
        'unit',
        'base_price',
        'image_path',
    ];

    protected function casts(): array
        {
            return [
                'base_price' => 'decimal:2' ,
                'is_active' => 'boolean' ,
            ];
        }
        
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function groupOffers(): HasMany
    {
        return $this->hasMany(GroupOffer::class);
    }

        public function isActive(): bool
    {
        return $this->is_active === true;
    }
}