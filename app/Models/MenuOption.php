<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'menu_option_group_id',
    'name',
    'additional_price',
    'is_available',
    'sort_order',
])]
class MenuOption extends Model
{
    protected function casts(): array
    {
        return [
            'menu_option_group_id' => 'integer',
            'additional_price' => 'decimal:2',
            'is_available' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    // Kelompok pilihan tempat opsi ini berada.
    public function optionGroup(): BelongsTo
    {
        return $this->belongsTo(
            MenuOptionGroup::class,
            'menu_option_group_id'
        );
    }
}