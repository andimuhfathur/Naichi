<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiFeedback extends Model
{
    protected $fillable = [
        'purchase_audit_id',
        'portion_prediction_item_id',
        'submitted_by',

        'model_name',
        'model_version',

        'feedback_type',

        'expected_data',
        'actual_data',

        'comment',
    ];

    protected function casts(): array
    {
        return [
            'expected_data' => 'array',
            'actual_data' => 'array',
        ];
    }

    public function purchaseAudit(): BelongsTo
    {
        return $this->belongsTo(
            PurchaseAudit::class
        );
    }

    public function portionPredictionItem(): BelongsTo
    {
        return $this->belongsTo(
            PortionPredictionItem::class
        );
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'submitted_by'
        );
    }
}
