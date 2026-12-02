<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BookingPreorderItem extends Model
{
    protected $fillable = [
        'booking_preorder_id',
        'menu_id',
        'menu_name_snapshot',
        'unit_price_snapshot',
        'quantity',
        'notes',
        'status',
        'order_item_id',
    ];

    protected function casts(): array
    {
        return [
            'booking_preorder_id' => 'integer',
            'menu_id' => 'integer',
            'unit_price_snapshot' => 'decimal:2',
            'quantity' => 'integer',
            'order_item_id' => 'integer',
        ];
    }

    public function preorder(): BelongsTo
    {
        return $this->belongsTo(BookingPreorder::class, 'booking_preorder_id');
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(
            BookingPreorderItemOption::class,
            'booking_preorder_item_id'
        );
    }
}
