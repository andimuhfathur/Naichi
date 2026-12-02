<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'payment_id',
    'provider',
    'provider_event_id',
    'event_type',
    'payload',
    'signature_verified',
    'processed_at',
])]
class PaymentEvent extends Model
{
    protected function casts(): array
    {
        return [
            'payment_id' => 'integer',
            'payload' => 'array',
            'signature_verified' => 'boolean',
            'processed_at' => 'datetime',
        ];
    }

    // Payment yang menerima event ini.
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}