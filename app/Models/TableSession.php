<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'booking_id',
    'session_code',
    'started_at',
    'ended_at',
    'status',
])]
class TableSession extends Model
{
    protected function casts(): array
    {
        return [
            'booking_id' => 'integer',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    // NULL jika sesi berasal dari pelanggan walk-in.
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    // Daftar meja yang digunakan dalam sesi.
    public function tableSessionTables(): HasMany
    {
        return $this->hasMany(TableSessionTable::class);
    }

    // Akses langsung ke meja-meja dalam sesi.
    public function cafeTables(): BelongsToMany
    {
        return $this->belongsToMany(
            CafeTable::class,
            'table_session_tables',
            'table_session_id',
            'cafe_table_id'
        )->withPivot('released_at')
            ->withTimestamps();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(SessionSettlement::class);
    }
}