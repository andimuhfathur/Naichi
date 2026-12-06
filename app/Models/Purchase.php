<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    protected $fillable = [
        'purchase_code',
        'supplier_id',
        'purchase_location_id',
        'purchased_by',
        'received_by',
        'merchant_code',
        'merchant_status',
        'purchase_channel',
        'purchased_at',
        'status',
        'total_amount',
        'received_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'purchased_at' => 'datetime',
            'received_at' => 'datetime',
            'total_amount' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(
            PurchaseLocation::class,
            'purchase_location_id'
        );
    }

    public function purchasedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'purchased_by');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    /**
     * Jam pembelian dalam zona waktu WITA.
     *
     * Contoh:
     * 06:15 -> 6.25
     */
    public function getPurchasedHourWitaAttribute(): ?float
    {
        if (!$this->purchased_at) {
            return null;
        }

        $time = $this->purchased_at
            ->copy()
            ->setTimezone('Asia/Makassar');

        return $time->hour + ($time->minute / 60);
    }
}
