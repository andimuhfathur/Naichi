<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookingPreorder extends Model
{
    protected $fillable = [
        'booking_id',
        'order_id',
        'converted_at',
    ];

    protected function casts(): array
    {
        return [
            'booking_id' => 'integer',
            'order_id' => 'integer',
            'converted_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingPreorderItem::class);
    }
}
