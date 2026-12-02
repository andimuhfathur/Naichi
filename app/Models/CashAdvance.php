<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'username',
    'amount',
    'description',
    'status',
    'created_by',
    'settled_by',
    'settled_at',
])]
class CashAdvance extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'created_by' => 'integer',
            'settled_by' => 'integer',
            'settled_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function settler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'settled_by');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
}
