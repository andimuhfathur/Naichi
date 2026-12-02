<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'unit_code',
    'name',
    'symbol',
    'dimension',
    'conversion_factor',
    'is_active',
])]
class IngredientUnit extends Model
{
    protected function casts(): array
    {
        return [
            'conversion_factor' => 'decimal:6',
            'is_active' => 'boolean',
        ];
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(
            Ingredient::class,
            'base_unit_id'
        );
    }
}
