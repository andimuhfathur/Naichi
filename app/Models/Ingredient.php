<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'ingredient_code',
    'name',
    'category',
    'base_unit_id',
    'minimum_stock',
    'description',
    'is_active',
])]
class Ingredient extends Model
{
    protected function casts(): array
    {
        return [
            'minimum_stock' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function baseUnit(): BelongsTo
    {
        return $this->belongsTo(
            IngredientUnit::class,
            'base_unit_id'
        );
    }

    public function stock(): HasOne
    {
        return $this->hasOne(IngredientStock::class);
    }
}
