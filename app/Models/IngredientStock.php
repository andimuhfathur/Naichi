<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'ingredient_id',
    'quantity_on_hand',
    'last_updated_at',
    'updated_by',
])]
class IngredientStock extends Model
{
    protected function casts(): array
    {
        return [
            'ingredient_id' => 'integer',
            'quantity_on_hand' => 'decimal:3',
            'last_updated_at' => 'datetime',
            'updated_by' => 'integer',
        ];
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'updated_by'
        );
    }
}
