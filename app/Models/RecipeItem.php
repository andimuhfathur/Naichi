<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecipeItem extends Model
{
    protected $fillable = [
        'recipe_id',
        'ingredient_id',
        'quantity_required',
        'waste_percentage',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity_required' => 'decimal:6',
            'waste_percentage' => 'decimal:2',
        ];
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    /**
     * Menghitung kebutuhan bahan termasuk waste.
     */
    public function getQuantityWithWasteAttribute(): float
    {
        $quantity = (float) $this->quantity_required;

        $waste = (float) $this->waste_percentage;

        return $quantity * (1 + ($waste / 100));
    }
}
