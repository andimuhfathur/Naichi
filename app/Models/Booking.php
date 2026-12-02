<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'created_by',
    'table_combination_id',
    'booking_code',
    'customer_name',
    'customer_phone',
    'customer_email',
    'starts_at',
    'slot_end_at',
    'party_size',
    'status',
    'expires_at',
    'notes',
])]
class Booking extends Model
{
    protected function casts(): array
    {
        return [
            'created_by' => 'integer',
            'table_combination_id' => 'integer',
            'party_size' => 'integer',
            'starts_at' => 'datetime',
            'slot_end_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    // User yang membuat booking.
    // Bisa NULL jika booking dibuat langsung oleh pelanggan.
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Kelompok meja yang dipilih saat reservasi.
    public function tableCombination(): BelongsTo
    {
        return $this->belongsTo(TableCombination::class);
    }

    // Daftar meja yang dialokasikan untuk booking.
    public function bookingTables(): HasMany
    {
        return $this->hasMany(BookingTable::class);
    }

    // Akses langsung ke meja-meja yang dialokasikan.
    public function cafeTables(): BelongsToMany
    {
        return $this->belongsToMany(
            CafeTable::class,
            'booking_tables',
            'booking_id',
            'cafe_table_id'
        )->withPivot('allocated_capacity')
            ->withTimestamps();
    }

    // Satu booking maksimal memiliki satu sesi meja.
    public function tableSession(): HasOne
    {
        return $this->hasOne(TableSession::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function preorder(): HasOne
    {
        return $this->hasOne(BookingPreorder::class);
    }
}