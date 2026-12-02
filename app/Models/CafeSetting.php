<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tax_enabled',
    'tax_rate',
    'service_charge_enabled',
    'service_charge_rate',
    'updated_by',
])]
class CafeSetting extends Model
{
    protected function casts(): array
    {
        return [
            'tax_enabled' => 'boolean',
            'tax_rate' => 'decimal:2',

            'service_charge_enabled' => 'boolean',
            'service_charge_rate' => 'decimal:2',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}