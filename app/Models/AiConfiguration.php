<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiConfiguration extends Model
{
    protected $fillable = [
        'model_key',
        'config_key',
        'config_value',
        'description',
        'version',
        'is_active',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'config_value' => 'json',
            'version' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'updated_by'
        );
    }
}
