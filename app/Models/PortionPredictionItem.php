<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PortionPredictionItem extends Model
{
    protected $fillable = [
        'portion_prediction_id',
        'menu_id',
        'recipe_id',

        'menu_snapshot',
        'recipe_snapshot',

        'predicted_portions',
        'max_capacity_portions',
        'recommended_portions',

        'ingredient_requirements',
        'condition_status',
        'actual_portions',
        'approved_by',
        'approved_at',
        'actual_recorded_by',
        'actual_recorded_at',

        'notes',
    ];

    protected function casts(): array
    {
        return [
            'menu_snapshot' => 'array',
            'recipe_snapshot' => 'array',

            'predicted_portions' => 'decimal:3',
            'max_capacity_portions' => 'decimal:3',
            'recommended_portions' => 'decimal:3',
            'actual_portions' => 'decimal:3',
            'approved_at' => 'datetime',
            'actual_recorded_at' => 'datetime',

            'ingredient_requirements' => 'array',
        ];
    }

    /**
     * Prediksi induk.
     */
    public function prediction(): BelongsTo
    {
        return $this->belongsTo(
            PortionPrediction::class,
            'portion_prediction_id'
        );
    }

    /**
     * Menu terkait.
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    /**
     * Resep yang digunakan.
     */
    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function actualRecorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actual_recorded_by');
    }

    /**
     * Feedback Admin.
     */
    public function feedback(): HasMany
    {
        return $this->hasMany(AiFeedback::class);
    }
}
