<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseItem extends Model
{
    protected $fillable = [
        'purchase_id',
        'ingredient_id',
        'quantity',
        'received_quantity',
        'received_base_quantity',
        'purchase_unit_name',
        'base_quantity_per_unit',
        'unit_price',
        'subtotal',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'received_quantity' => 'decimal:3',
            'received_base_quantity' => 'decimal:3',
            'base_quantity_per_unit' => 'decimal:6',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    /**
     * Jumlah klaim dalam satuan dasar bahan.
     *
     * quantity * base_quantity_per_unit
     */
    public function getBaseQuantityAttribute(): float
    {
        return (float) $this->quantity
            * (float) $this->base_quantity_per_unit;
    }

    /**
     * Harga per satuan dasar bahan.
     *
     * unit_price / base_quantity_per_unit
     */
    public function getBaseUnitPriceAttribute(): float
    {
        $conversion = (float) $this->base_quantity_per_unit;

        if ($conversion <= 0) {
            return 0.0;
        }

        return (float) $this->unit_price / $conversion;
    }

    /**
     * Jumlah aktual yang diterima dalam satuan dasar.
     *
     * NULL berarti belum diverifikasi.
     */
    public function getActualReceivedBaseQuantityAttribute(): ?float
    {
        if ($this->received_base_quantity === null) {
            return null;
        }

        return (float) $this->received_base_quantity;
    }

    /**
     * Persentase kekurangan penerimaan.
     *
     * Contoh:
     * Klaim 3 KG, diterima 2.5 KG = 16.67%.
     */
    public function getShortagePercentageAttribute(): ?float
    {
        $claimed = $this->base_quantity;

        if (
            $this->received_base_quantity === null
            || $claimed <= 0
        ) {
            return null;
        }

        $received = (float) $this->received_base_quantity;

        if ($received >= $claimed) {
            return 0.0;
        }

        return (($claimed - $received) / $claimed) * 100;
    }
}
