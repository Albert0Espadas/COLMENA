<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupOffer extends Model
{
    //
    protected $fillable = [
        'title',
        'regular_price',
        'unit_price',
        'min_quantity',
        'max_quantity',
        'starts_at',
        'ends_at',
    ];

        
    protected function casts(): array
    {
        return [
            'regular_price' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'min_quantity' => 'integer',
            'max_quantity' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function offerReviews(): HasMany
    {
        return $this->hasMany(OfferReview::class,'offer_id');
    
    }
    
    public function participations(): HasMany
    {
        return $this->hasMany(Participation::class,'offer_id');
    }

    // es un borrador?
    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isPendingReview(): bool
    {
        return $this->status === 'pending_review';
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isGoalReached(): bool
    {
        return $this->status === 'goal_reached';
    }

    public function isCompleted(): bool 
    {
        return $this->status === 'completed';
    }

    public function isExpired(): bool 
    {
        return $this->status === 'expired';
    }

    public function isRejected(): bool 
    {
        return $this->status === 'rejected';
    }

    public function isCancelled(): bool 
    {
        return $this->status === 'cancelled';
    }

        // CALCULAR EL AHORRO POR UNIDAD
    public function savingsPerUnit(): string
    {
        return bcsub($this->regular_price, $this->unit_price, 2);
    }


    // CALCULAR EL PORCENTAJE DE DESCUENTO
    public function discountPercentage(): string
    {
        $savings = $this->savingsPerUnit();

        $percentage = bcmul($savings, '100', 2);

        return bcdiv($percentage, $this->regular_price, 2);
    }

        // CALCULAR LAS UNIDADES PAGADAS O CONFIRMADAS
    public function purchasedQuantity(): int
    {
        return (int) $this->participations()
            ->whereIn('status', ['paid', 'confirmed'])
            ->sum('quantity');
    }
     
    // CALCULAR EL PORCENTAJE DE PROGRESO COLECTIVO
    public function progressPercentage(): float
    {
        return round(
            ($this->purchasedQuantity() / $this->min_quantity) * 100,
            2
        );
    }

        // CALCULAR LAS UNIDADES FALTANTES PARA LA META
    public function remainingQuantityToGoal(): int
    {
        return max(0, $this->min_quantity - $this->purchasedQuantity());
    }


        // CALCULAR LAS UNIDADES DISPONIBLES
    public function availableQuantity(): int
    {
        return max(0, $this->max_quantity - $this->purchasedQuantity());
    }

    // COMPROBAR SI SE ALCANZO LA META COLECTIVA
    public function hasReachedGoal(): bool
    {
        return $this->purchasedQuantity() >= $this->min_quantity;
    }

    // COMPROBAR SI SE ALCANZO EL LIMITE DE UNIDADES
    public function isSoldOut(): bool
    {
        return $this->availableQuantity() === 0;
    }

    // COMPROBAR SI LA OFERTA YA INICIO
    public function hasStarted(): bool
    {
        return $this->starts_at !== null
            && $this->starts_at->lte(now());
    }

    // COMPROBAR SI SE ALCANZO LA FECHA LIMITE
    public function hasEnded(): bool
    {
        return $this->ends_at->lte(now());
    }
}
