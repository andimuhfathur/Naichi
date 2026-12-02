<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'recipe_id',
    'ingredient_id',
    'quantity_required',
    'waste_percentage',
    'notes',
])]
class RecipeItem extends Model
{
    protected function casts(): array
    {
        return [
            'recipe_id' => 'integer',
            'ingredient_id' => 'integer',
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
}
