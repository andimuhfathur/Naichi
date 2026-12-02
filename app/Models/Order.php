<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'table_session_id',
    'settlement_id',
    'order_code',
    'order_type',
    'status',
    'subtotal',
    'tax_rate_snapshot',
    'tax_amount',
    'service_rate_snapshot',
    'service_amount',
    'total_amount',
    'notes',
])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'table_session_id' => 'integer',
            'settlement_id' => 'integer',
            'subtotal' => 'decimal:2',
            'tax_rate_snapshot' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'service_rate_snapshot' => 'decimal:2',
            'service_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    // Sesi meja tempat pesanan dibuat.
    public function tableSession(): BelongsTo
    {
        return $this->belongsTo(TableSession::class);
    }

    // Detail item dalam pesanan.
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    
    public function settlement(): BelongsTo
    {
        return $this->belongsTo(SessionSettlement::class, 'settlement_id');
    }

    public function bookingPreorder(): HasOne
    {
        return $this->hasOne(
            BookingPreorder::class,
            'order_id'
        );
    }
}