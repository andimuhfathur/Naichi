
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_location_logs', function (Blueprint $table) {
            $table->id();

            // Pegawai yang mengirimkan lokasi.
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Lokasi pembelian yang diklaim.
            $table->foreignId('purchase_location_id')
                ->nullable()
                ->constrained('purchase_locations')
                ->restrictOnDelete();

            // Transaksi terkait.
            $table->foreignId('purchase_id')
                ->nullable()
                ->constrained('purchases')
                ->restrictOnDelete();

            // Koordinat aktual perangkat.
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);

            // Akurasi GPS dalam meter.
            $table->decimal('accuracy_meters', 10, 2)->nullable();

            // Snapshot koordinat lokasi tujuan.
            $table->decimal('target_latitude', 10, 7)->nullable();
            $table->decimal('target_longitude', 10, 7)->nullable();

            // Snapshot radius geofence.
            $table->unsignedInteger('geofence_radius_meters')
                ->nullable();

            // Jarak aktual perangkat terhadap lokasi tujuan.
            $table->decimal('distance_meters', 12, 2)->nullable();

            // Waktu perangkat merekam lokasi.
            $table->dateTimeTz('recorded_at');

            // Waktu server menerima data.
            $table->dateTimeTz('received_at');

            // location_update, geofence_enter, geofence_exit
            $table->string('event_type', 30)
                ->default('location_update');

            // inside, outside, unknown
            $table->string('geofence_status', 20)
                ->default('unknown');

            // Informasi tambahan perangkat.
            $table->jsonb('metadata')->nullable();

            $table->timestamps();

            // Index pencarian riwayat lokasi.
            $table->index(
                ['user_id', 'recorded_at'],
                'employee_location_user_time_index'
            );

            $table->index(
                ['purchase_location_id', 'recorded_at'],
                'employee_location_place_time_index'
            );

            $table->index(
                ['purchase_id', 'recorded_at'],
                'employee_location_purchase_time_index'
            );

            $table->index(
                ['geofence_status', 'recorded_at'],
                'employee_location_geofence_time_index'
            );
        });

        DB::statement("
            ALTER TABLE employee_location_logs
            ADD CONSTRAINT employee_location_latitude_valid
            CHECK (latitude BETWEEN -90 AND 90)
        ");

        DB::statement("
            ALTER TABLE employee_location_logs
            ADD CONSTRAINT employee_location_longitude_valid
            CHECK (longitude BETWEEN -180 AND 180)
        ");

        DB::statement("
            ALTER TABLE employee_location_logs
            ADD CONSTRAINT employee_location_accuracy_valid
            CHECK (
                accuracy_meters IS NULL
                OR accuracy_meters >= 0
            )
        ");

        DB::statement("
            ALTER TABLE employee_location_logs
            ADD CONSTRAINT employee_location_target_latitude_valid
            CHECK (
                target_latitude IS NULL
                OR target_latitude BETWEEN -90 AND 90
            )
        ");

        DB::statement("
            ALTER TABLE employee_location_logs
            ADD CONSTRAINT employee_location_target_longitude_valid
            CHECK (
                target_longitude IS NULL
                OR target_longitude BETWEEN -180 AND 180
            )
        ");

        DB::statement("
            ALTER TABLE employee_location_logs
            ADD CONSTRAINT employee_location_radius_valid
            CHECK (
                geofence_radius_meters IS NULL
                OR geofence_radius_meters > 0
            )
        ");

        DB::statement("
            ALTER TABLE employee_location_logs
            ADD CONSTRAINT employee_location_distance_valid
            CHECK (
                distance_meters IS NULL
                OR distance_meters >= 0
            )
        ");

        DB::statement("
            ALTER TABLE employee_location_logs
            ADD CONSTRAINT employee_location_event_valid
            CHECK (
                event_type IN (
                    'location_update',
                    'geofence_enter',
                    'geofence_exit'
                )
            )
        ");

        DB::statement("
            ALTER TABLE employee_location_logs
            ADD CONSTRAINT employee_location_geofence_valid
            CHECK (
                geofence_status IN (
                    'inside',
                    'outside',
                    'unknown'
                )
            )
        ");

        DB::statement("
            ALTER TABLE employee_location_logs
            ADD CONSTRAINT employee_location_target_consistent
            CHECK (
                (
                    target_latitude IS NULL
                    AND target_longitude IS NULL
                    AND geofence_radius_meters IS NULL
                    AND distance_meters IS NULL
                )
                OR
                (
                    target_latitude IS NOT NULL
                    AND target_longitude IS NOT NULL
                    AND geofence_radius_meters IS NOT NULL
                    AND distance_meters IS NOT NULL
                )
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_location_logs');
    }
};
