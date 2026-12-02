<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'booking_id',
    'cafe_table_id',
    'allocated_capacity',
])]
class BookingTable extends Model
{
    protected function casts(): array
    {
        return [
            'booking_id' => 'integer',
            'cafe_table_id' => 'integer',
            'allocated_capacity' => 'integer',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function cafeTable(): BelongsTo
    {
        return $this->belongsTo(CafeTable::class);
    }
}