<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_item_id',
    'changed_by',
    'previous_status',
    'new_status',
    'notes',
    'changed_at',
])]
class KitchenStatusLog extends Model
{
    protected function casts(): array
    {
        return [
            'order_item_id' => 'integer',
            'changed_by' => 'integer',
            'changed_at' => 'datetime',
        ];
    }

    // Item pesanan yang statusnya berubah.
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    // User yang melakukan perubahan.
    // NULL jika perubahan dilakukan sistem.
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}