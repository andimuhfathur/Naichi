<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortionPredictionIngredient extends Model
{
    protected $fillable = [
        'portion_prediction_id',
        'ingredient_id',

        'ingredient_snapshot',

        'predicted_usage_quantity',
        'average_daily_usage_14',
        'current_stock_quantity',
        'incoming_purchase_quantity',

        'waste_buffer_pct',
        'waste_buffer_quantity',

        'recommended_purchase_quantity',

        'unit_name',
        'status',

        'input_snapshot',
        'model_output',
        'template_pesan_wa',

        'notes',
    ];

    protected function casts(): array
    {
        return [
            'ingredient_snapshot' => 'array',

            'predicted_usage_quantity' => 'decimal:3',
            'average_daily_usage_14' => 'decimal:3',
            'current_stock_quantity' => 'decimal:3',
            'incoming_purchase_quantity' => 'decimal:3',

            'waste_buffer_pct' => 'decimal:3',
            'waste_buffer_quantity' => 'decimal:3',

            'recommended_purchase_quantity' => 'decimal:3',

            'input_snapshot' => 'array',
            'model_output' => 'array',
        ];
    }

    public function prediction(): BelongsTo
    {
        return $this->belongsTo(
            PortionPrediction::class,
            'portion_prediction_id'
        );
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }
}
