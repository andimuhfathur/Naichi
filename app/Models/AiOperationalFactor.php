<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiOperationalFactor extends Model
{
    protected $fillable = ['operational_date', 'is_holiday', 'is_ramadhan', 'is_paceklik', 'hujan_intensity', 'promo_aktif', 'capacity_max', 'updated_by'];
    protected function casts(): array
    {
        return ['operational_date' => 'date', 'is_holiday' => 'boolean', 'is_ramadhan' => 'boolean', 'is_paceklik' => 'boolean', 'hujan_intensity' => 'integer', 'promo_aktif' => 'boolean', 'capacity_max' => 'integer'];
    }
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
