<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'menu_id',
    'name',
    'is_required',
    'min_select',
    'max_select',
    'sort_order',
])]
class MenuOptionGroup extends Model
{
    protected function casts(): array
    {
        return [
            'menu_id' => 'integer',
            'is_required' => 'boolean',
            'min_select' => 'integer',
            'max_select' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    // Menu pemilik kelompok pilihan.
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    // Daftar opsi dalam kelompok.
    public function options(): HasMany
    {
        return $this->hasMany(MenuOption::class, 'menu_option_group_id');
    }
}