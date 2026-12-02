<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingPreorderItemOption extends Model
{
    protected $fillable = [
        'booking_preorder_item_id',
        'menu_option_id',
        'option_name_snapshot',
        'additional_price_snapshot',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'booking_preorder_item_id' => 'integer',
            'menu_option_id' => 'integer',
            'additional_price_snapshot' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }

    public function preorderItem(): BelongsTo
    {
        return $this->belongsTo(
            BookingPreorderItem::class,
            'booking_preorder_item_id'
        );
    }

    public function menuOption(): BelongsTo
    {
        return $this->belongsTo(MenuOption::class);
    }
}
