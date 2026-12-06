<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'booking_id',
    'settlement_id',
    'cash_advance_id',
    'payment_code',
    'purpose',
    'amount',
    'method',
    'status',
    'provider',
    'provider_reference',
    'snap_token',
    'redirect_url',
    'qris_url',
    'qr_string',
    'midtrans_transaction_id',
    'payment_expires_at',
    'provider_response',
    'paid_at',
    'confirmed_by',
    'confirmed_at',
])]

class Payment extends Model
{
    protected function casts(): array
    {
        return [
            'booking_id' => 'integer',
            'settlement_id' => 'integer',
            'cash_advance_id' => 'integer',
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'confirmed_by' => 'integer',
            'confirmed_at' => 'datetime',
            'payment_expires_at' => 'datetime',
            'provider_response' => 'array',
        ];
    }

    // Pembayaran DP reservasi.
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    // Pembayaran tagihan gabungan.
    public function settlement(): BelongsTo
    {
        return $this->belongsTo(SessionSettlement::class);
    }

    // Kasir yang melakukan konfirmasi manual.
    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    // Riwayat event pembayaran.
    public function events(): HasMany
    {
        return $this->hasMany(PaymentEvent::class);
    }

    public function cashAdvance(): BelongsTo
    {
        return $this->belongsTo(CashAdvance::class);
    }
}