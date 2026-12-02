<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'table_session_id',
    'cafe_table_id',
    'released_at',
])]
class TableSessionTable extends Model
{
    protected function casts(): array
    {
        return [
            'table_session_id' => 'integer',
            'cafe_table_id' => 'integer',
            'released_at' => 'datetime',
        ];
    }

    public function tableSession(): BelongsTo
    {
        return $this->belongsTo(TableSession::class);
    }

    public function cafeTable(): BelongsTo
    {
        return $this->belongsTo(CafeTable::class);
    }
}