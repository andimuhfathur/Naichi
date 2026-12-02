<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Attributes\Fillable;


#[Fillable([
    'category_id',
    'name',
    'kitchen_station',
    'description',
    'price',
    'image_path',
    'is_available',
    'is_active',
    'unavailable_reason',
    'availability_updated_by',
    'availability_updated_at',
])]
class Menu extends Model
{
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_available' => 'boolean',
            'is_active' => 'boolean',
            'availability_updated_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'category_id');
    }

    public function optionGroups(): HasMany
    {
        return $this->hasMany(MenuOptionGroup::class);
    }

    public function availabilityUpdatedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'availability_updated_by'
        );
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }
}