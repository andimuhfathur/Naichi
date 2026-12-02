<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'description',
    'sort_order',
    'is_active',
])]
class MenuCategory extends Model
{
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    // Satu kategori memiliki banyak menu.
    public function menus(): HasMany
    {
        return $this->hasMany(Menu::class, 'category_id');
    }
}