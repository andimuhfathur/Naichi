<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'area_id',
    'table_code',
    'capacity',
    'position_x',
    'position_y',
    'rotation',
    'is_reservable',
    'is_active',
])]
class CafeTable extends Model
{
    protected function casts(): array
    {
        return [
            'area_id' => 'integer',
            'capacity' => 'integer',
            'position_x' => 'decimal:2',
            'position_y' => 'decimal:2',
            'rotation' => 'decimal:2',
            'is_reservable' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function combinationMembers(): HasMany
    {
        return $this->hasMany(TableCombinationMember::class);
    }

    public function tableCombinations(): BelongsToMany
    {
        return $this->belongsToMany(
            TableCombination::class,
            'table_combination_members',
            'cafe_table_id',
            'table_combination_id'
        )->withTimestamps();
    }
}