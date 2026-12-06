<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PortionPrediction extends Model
{
    protected $fillable = [
        'prediction_code',
        'target_date',

        'model_name',
        'model_version',
        'status',

        'predicted_total_portions',
        'recommended_total_portions',
        'capacity_limit',

        'generated_by',
        'generated_at',
        'published_at',

        'input_snapshot',
        'configuration_snapshot',
        'model_output',
        'output_summary',

        'error_message',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'target_date' => 'date',

            'predicted_total_portions' => 'decimal:3',
            'recommended_total_portions' => 'decimal:3',
            'capacity_limit' => 'decimal:3',

            'generated_at' => 'datetime',
            'published_at' => 'datetime',

            'input_snapshot' => 'array',
            'configuration_snapshot' => 'array',
            'model_output' => 'array',
            'output_summary' => 'array',
        ];
    }

    /**
     * Pegawai yang menghasilkan prediksi.
     */
    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    /**
     * Seluruh prediksi berdasarkan menu.
     */
    public function items(): HasMany
    {
        return $this->hasMany(PortionPredictionItem::class);
    }

    /**
     * Seluruh rekomendasi kebutuhan bahan.
     */
    public function ingredients(): HasMany
    {
        return $this->hasMany(
            PortionPredictionIngredient::class
        );
    }
}
