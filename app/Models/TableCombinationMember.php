<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'table_combination_id',
    'cafe_table_id',
])]
class TableCombinationMember extends Model
{
    protected function casts(): array
    {
        return [
            'table_combination_id' => 'integer',
            'cafe_table_id' => 'integer',
        ];
    }

    public function tableCombination(): BelongsTo
    {
        return $this->belongsTo(TableCombination::class);
    }

    public function cafeTable(): BelongsTo
    {
        return $this->belongsTo(CafeTable::class);
    }
}