<?php

namespace App\Services\AI;

use App\Models\{EmployeeLocationLog, Purchase};
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class GeoFenceService
{
    /**
     * Catat GPS ketika stocker tiba di lokasi pembelian.
     * Akurasi yang buruk menghasilkan status unknown, bukan klaim inside/outside.
     * GPS browser tetap bukti pendukung dan tidak dapat dianggap anti-spoof mutlak.
     */
    public function record(Purchase $purchase, int $userId, array $gps, string $event): EmployeeLocationLog
    {
        $location = $purchase->location;
        if (!$location) {
            throw ValidationException::withMessages([
                'purchase_location_id' => ['Lokasi pembelian terdaftar wajib dipilih untuk memeriksa geofence.'],
            ]);
        }

        $lat = (float) $gps['latitude'];
        $lng = (float) $gps['longitude'];
        $accuracy = isset($gps['accuracy_meters']) ? (float) $gps['accuracy_meters'] : null;
        $distance = $this->distance($lat, $lng, (float) $location->latitude, (float) $location->longitude);
        $quality = $this->quality($gps, $accuracy);
        $accuracyLimit = (int) config('naichi.gps.low_accuracy_warning_meters', 100);
        $qualityUsable = $accuracy !== null && $accuracy <= $accuracyLimit && !$quality['stale'] && !$quality['future'];
        $geofenceStatus = !$qualityUsable
            ? 'unknown'
            : ($distance <= (int) $location->radius_meters ? 'inside' : 'outside');

        $metadata = array_merge($gps['metadata'] ?? [], [
            'capture_stage' => 'purchase_arrival',
            'gps_accuracy_warning' => !$qualityUsable,
            'gps_timestamp_stale' => $quality['stale'],
            'gps_timestamp_future' => $quality['future'],
            'geofence_confidence' => $qualityUsable ? 'usable' : 'limited',
        ]);

        $log = EmployeeLocationLog::create([
            'user_id' => $userId,
            'purchase_location_id' => $location->id,
            'purchase_id' => $purchase->id,
            'latitude' => $lat,
            'longitude' => $lng,
            'accuracy_meters' => $accuracy,
            'target_latitude' => $location->latitude,
            'target_longitude' => $location->longitude,
            'geofence_radius_meters' => $location->radius_meters,
            'distance_meters' => round($distance, 2),
            'recorded_at' => $quality['recorded_at'],
            'received_at' => now(),
            'event_type' => $event,
            'geofence_status' => $geofenceStatus,
            'metadata' => $metadata,
        ]);

        if ($geofenceStatus === 'outside') {
            app(AiAlertService::class)->create(
                'geofence_outside',
                'warning',
                'Lokasi pembelian di luar geofence',
                "Pegawai {$userId} tercatat {$distance} meter dari lokasi {$location->name}; radius {$location->radius_meters} meter.",
                'purchase',
                $purchase->id,
                ['employee_id' => $userId, 'distance_meters' => round($distance, 2), 'radius_meters' => $location->radius_meters, 'event' => $event, 'location_log_id' => $log->id]
            );
        }

        if (!$qualityUsable) {
            app(AiAlertService::class)->create(
                'gps_quality_warning',
                'warning',
                'Kualitas data GPS perlu diperiksa',
                'Akurasi GPS tidak tersedia/terlalu rendah atau timestamp GPS tidak wajar. Status geofence ditandai unknown dan perlu pemeriksaan manual.',
                'purchase',
                $purchase->id,
                [
                    'employee_id' => $userId,
                    'accuracy_meters' => $accuracy,
                    'timestamp_stale' => $quality['stale'],
                    'timestamp_future' => $quality['future'],
                    'location_log_id' => $log->id,
                ]
            );
        }

        return $log;
    }

    /** GPS penerimaan direkam sebagai konteks penerimaan di cafe, bukan dibandingkan dengan geofence pasar. */
    public function recordReceiving(Purchase $purchase, int $userId, array $gps): EmployeeLocationLog
    {
        $accuracy = isset($gps['accuracy_meters']) ? (float) $gps['accuracy_meters'] : null;
        $quality = $this->quality($gps, $accuracy);
        $accuracyLimit = (int) config('naichi.gps.low_accuracy_warning_meters', 100);
        $qualityUsable = $accuracy !== null && $accuracy <= $accuracyLimit && !$quality['stale'] && !$quality['future'];

        $log = EmployeeLocationLog::create([
            'user_id' => $userId,
            'purchase_id' => $purchase->id,
            'purchase_location_id' => null,
            'latitude' => (float) $gps['latitude'],
            'longitude' => (float) $gps['longitude'],
            'accuracy_meters' => $accuracy,
            'recorded_at' => $quality['recorded_at'],
            'received_at' => now(),
            'event_type' => 'location_update',
            'geofence_status' => 'unknown',
            'metadata' => array_merge($gps['metadata'] ?? [], [
                'capture_stage' => 'goods_receiving',
                'geofence' => 'not_evaluated',
                'gps_accuracy_warning' => !$qualityUsable,
                'gps_timestamp_stale' => $quality['stale'],
                'gps_timestamp_future' => $quality['future'],
            ]),
        ]);

        if (!$qualityUsable) {
            app(AiAlertService::class)->create(
                'gps_quality_warning',
                'warning',
                'Kualitas GPS penerimaan perlu diperiksa',
                'GPS saat penerimaan barang memiliki akurasi rendah/tidak tersedia atau timestamp tidak wajar. Penerimaan tetap dicatat.',
                'purchase',
                $purchase->id,
                ['employee_id' => $userId, 'accuracy_meters' => $accuracy, 'timestamp_stale' => $quality['stale'], 'timestamp_future' => $quality['future'], 'location_log_id' => $log->id, 'capture_stage' => 'goods_receiving']
            );
        }

        return $log;
    }

    private function quality(array $gps, ?float $accuracy): array
    {
        $recordedAt = isset($gps['recorded_at'])
            ? Carbon::parse($gps['recorded_at'])
            : now();
        $now = now();
        $deltaMinutes = abs($now->getTimestamp() - $recordedAt->getTimestamp()) / 60;
        $staleLimit = max(1, (int) config('naichi.gps.stale_reading_warning_minutes', 15));
        $futureTolerance = max(0, (int) config('naichi.gps.future_timestamp_tolerance_minutes', 2));

        return [
            'recorded_at' => $recordedAt,
            'stale' => $deltaMinutes > $staleLimit && $recordedAt->lessThanOrEqualTo($now),
            'future' => $recordedAt->greaterThan($now->copy()->addMinutes($futureTolerance)),
        ];
    }

    private function distance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return 2 * $earthRadius * atan2(sqrt($a), sqrt(1 - $a));
    }
}
