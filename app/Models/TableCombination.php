<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'area_id',
    'name',
    'is_active',
])]
class TableCombination extends Model
{
    protected function casts(): array
    {
        return [
            'area_id' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(TableCombinationMember::class);
    }

    public function cafeTables(): BelongsToMany
    {
        return $this->belongsToMany(
            CafeTable::class,
            'table_combination_members',
            'table_combination_id',
            'cafe_table_id'
        )->withTimestamps();
    }
}