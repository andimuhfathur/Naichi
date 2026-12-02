<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SessionSettlement extends Model
{
    protected $fillable = [
        'table_session_id',
        'settlement_code',
        'subtotal',
        'tax_rate_snapshot',
        'tax_amount',
        'service_rate_snapshot',
        'service_amount',
        'gross_amount',
        'booking_dp_credit',
        'amount_due',
        'status',
        'requested_at',
        'paid_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'tax_rate_snapshot' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'service_rate_snapshot' => 'decimal:2',
            'service_amount' => 'decimal:2',
            'gross_amount' => 'decimal:2',
            'booking_dp_credit' => 'decimal:2',
            'amount_due' => 'decimal:2',
            'requested_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function tableSession(): BelongsTo
    {
        return $this->belongsTo(TableSession::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'settlement_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'settlement_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}