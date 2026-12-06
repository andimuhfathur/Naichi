<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IngredientUnit extends Model
{
    protected $fillable = [
        'unit_code',
        'name',
        'symbol',
        'dimension',
        'conversion_factor',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'conversion_factor' => 'decimal:8',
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
