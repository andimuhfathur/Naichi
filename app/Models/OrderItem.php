<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'order_id',
    'menu_id',
    'menu_name_snapshot',
    'unit_price_snapshot',
    'quantity',
    'notes',
    'status',
    'cancelled_by',
    'cancelled_at',
    'cancellation_reason',
])]
class OrderItem extends Model
{
    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'menu_id' => 'integer',
            'unit_price_snapshot' => 'decimal:2',
            'quantity' => 'integer',
            'cancelled_by' => 'integer',
            'cancelled_at' => 'datetime',
        ];
    }

    // Pesanan induk dari item ini.
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    // Menu katalog yang menjadi sumber item.
    // Bisa NULL jika menu sudah dihapus.
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    // User yang membatalkan item.
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    // Pilihan tambahan dari item ini.
    public function options(): HasMany
    {
        return $this->hasMany(OrderItemOption::class);
    }

    public function kitchenStatusLogs(): HasMany
    {
        return $this->hasMany(KitchenStatusLog::class);
    }

    public function bookingPreorderItem(): HasOne
    {
        return $this->hasOne(
            BookingPreorderItem::class,
            'order_item_id'
        );
    }
}