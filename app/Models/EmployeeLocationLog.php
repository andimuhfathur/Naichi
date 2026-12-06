<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeLocationLog extends Model
{
    protected $fillable = [
        'user_id',
        'purchase_location_id',
        'purchase_id',

        'latitude',
        'longitude',
        'accuracy_meters',

        'target_latitude',
        'target_longitude',
        'geofence_radius_meters',
        'distance_meters',

        'recorded_at',
        'received_at',

        'event_type',
        'geofence_status',

        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',

            'accuracy_meters' => 'decimal:2',

            'target_latitude' => 'decimal:7',
            'target_longitude' => 'decimal:7',

            'geofence_radius_meters' => 'integer',
            'distance_meters' => 'decimal:2',

            'recorded_at' => 'datetime',
            'received_at' => 'datetime',

            'metadata' => 'array',
        ];
    }

    /**
     * Pegawai pemilik data lokasi.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Lokasi pembelian yang diklaim.
     */
    public function purchaseLocation(): BelongsTo
    {
        return $this->belongsTo(
            PurchaseLocation::class,
            'purchase_location_id'
        );
    }

    /**
     * Transaksi pembelian terkait.
     */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    /**
     * Memeriksa apakah pegawai berada
     * di dalam radius geofence.
     */
    public function isInsideGeofence(): bool
    {
        return $this->geofence_status === 'inside';
    }

    /**
     * Memeriksa apakah data GPS memiliki
     * informasi geofence lengkap.
     */
    public function hasGeofenceEvidence(): bool
    {
        return $this->target_latitude !== null
            && $this->target_longitude !== null
            && $this->geofence_radius_meters !== null
            && $this->distance_meters !== null;
    }
}
