<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseAudit extends Model
{
    protected $fillable = [
        'purchase_id',
        'purchase_item_id',
        'audit_stage',
        'audit_version',

        'model_name',
        'model_version',

        'status',
        'status_peringatan',
        'kirim_notif_admin',

        'risk_level',
        'recommendation',
        'anomaly_score',

        'baseline_unit_price',
        'observed_unit_price',
        'price_difference_amount',

        'price_deviation_percentage',
        'quantity_deviation_percentage',

        'input_snapshot',
        'model_output',
        'findings',

        'audited_at',
        'error_message',

        'reviewed_by',
        'review_status',
        'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'audit_version' => 'integer',

            'kirim_notif_admin' => 'boolean',

            'anomaly_score' => 'decimal:6',

            'baseline_unit_price' => 'decimal:2',
            'observed_unit_price' => 'decimal:2',
            'price_difference_amount' => 'decimal:2',

            'price_deviation_percentage' => 'decimal:2',
            'quantity_deviation_percentage' => 'decimal:2',

            'input_snapshot' => 'array',
            'model_output' => 'array',
            'findings' => 'array',

            'audited_at' => 'datetime',
        ];
    }

    /**
     * Transaksi induk.
     */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    /**
     * Bahan spesifik yang diaudit.
     */
    public function purchaseItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseItem::class);
    }

    /**
     * Admin yang memeriksa hasil audit.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Feedback Admin terhadap hasil audit.
     */
    public function feedback(): HasMany
    {
        return $this->hasMany(AiFeedback::class);
    }

    /**
     * Apakah audit sudah selesai?
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Apakah audit memerlukan notifikasi?
     */
    public function requiresAdminNotification(): bool
    {
        return $this->kirim_notif_admin
            && $this->status === 'completed';
    }
}
