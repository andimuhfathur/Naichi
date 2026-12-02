<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_item_id',
    'menu_option_id',
    'option_name_snapshot',
    'additional_price_snapshot',
    'quantity',
])]
class OrderItemOption extends Model
{
    protected function casts(): array
    {
        return [
            'order_item_id' => 'integer',
            'menu_option_id' => 'integer',
            'additional_price_snapshot' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }

    // Item pesanan yang memiliki pilihan tambahan ini.
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    // Opsi dari katalog menu.
    // Bisa NULL jika opsi sudah dihapus.
    public function menuOption(): BelongsTo
    {
        return $this->belongsTo(MenuOption::class);
    }
}