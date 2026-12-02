<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'floor_number',
    'description',
    'sort_order',
    'is_active',
])]
class Area extends Model
{
    protected function casts(): array
    {
        return [
            'floor_number' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function cafeTables(): HasMany
    {
        return $this->hasMany(CafeTable::class);
    }

    public function tableCombinations(): HasMany
    {
        return $this->hasMany(TableCombination::class);
    }
}