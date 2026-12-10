<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_location_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('employee_location_logs', 'target_latitude')) {
                $table->decimal('target_latitude', 10, 7)->nullable();
            }

            if (!Schema::hasColumn('employee_location_logs', 'target_longitude')) {
                $table->decimal('target_longitude', 10, 7)->nullable();
            }

            if (!Schema::hasColumn('employee_location_logs', 'geofence_radius_meters')) {
                $table->unsignedInteger('geofence_radius_meters')->nullable();
            }

            if (!Schema::hasColumn('employee_location_logs', 'distance_meters')) {
                $table->decimal('distance_meters', 12, 2)->nullable();
            }
        });

        $constraints = [
            'employee_location_latitude_valid' =>
                'CHECK (latitude BETWEEN -90 AND 90)',

            'employee_location_longitude_valid' =>
                'CHECK (longitude BETWEEN -180 AND 180)',

            'employee_location_accuracy_valid' =>
                'CHECK (accuracy_meters IS NULL OR accuracy_meters >= 0)',

            'employee_location_target_latitude_valid' =>
                'CHECK (target_latitude IS NULL OR target_latitude BETWEEN -90 AND 90)',

            'employee_location_target_longitude_valid' =>
                'CHECK (target_longitude IS NULL OR target_longitude BETWEEN -180 AND 180)',

            'employee_location_radius_valid' =>
                'CHECK (geofence_radius_meters IS NULL OR geofence_radius_meters > 0)',

            'employee_location_distance_valid' =>
                'CHECK (distance_meters IS NULL OR distance_meters >= 0)',

            'employee_location_event_valid' =>
                "CHECK (event_type IN ('location_update', 'geofence_enter', 'geofence_exit'))",

            'employee_location_geofence_valid' =>
                "CHECK (geofence_status IN ('inside', 'outside', 'unknown'))",

            'employee_location_target_consistent' =>
                'CHECK (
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
                )',
        ];

        foreach ($constraints as $name => $definition) {
            $exists = DB::selectOne(
                'SELECT EXISTS (
                    SELECT 1
                    FROM pg_constraint
                    WHERE conrelid = ?::regclass
                    AND conname = ?
                ) AS present',
                ['employee_location_logs', $name]
            );

            if (!$exists->present) {
                DB::statement(
                    "ALTER TABLE employee_location_logs
                    ADD CONSTRAINT {$name} {$definition}"
                );
            }
        }

        $indexExists = DB::selectOne(
            "SELECT EXISTS (
                SELECT 1
                FROM pg_indexes
                WHERE tablename = 'employee_location_logs'
                AND indexname = 'employee_location_geofence_time_index'
            ) AS present"
        );

        if (!$indexExists->present) {
            DB::statement(
                'CREATE INDEX employee_location_geofence_time_index
                ON employee_location_logs (geofence_status, recorded_at)'
            );
        }
    }

    public function down(): void
    {
        DB::statement(
            'DROP INDEX IF EXISTS employee_location_geofence_time_index'
        );

        $constraints = [
            'employee_location_latitude_valid',
            'employee_location_longitude_valid',
            'employee_location_accuracy_valid',
            'employee_location_target_latitude_valid',
            'employee_location_target_longitude_valid',
            'employee_location_radius_valid',
            'employee_location_distance_valid',
            'employee_location_event_valid',
            'employee_location_geofence_valid',
            'employee_location_target_consistent',
        ];

        foreach ($constraints as $name) {
            DB::statement(
                "ALTER TABLE employee_location_logs
                DROP CONSTRAINT IF EXISTS {$name}"
            );
        }

        Schema::table('employee_location_logs', function (Blueprint $table) {
            $columns = [
                'target_latitude',
                'target_longitude',
                'geofence_radius_meters',
                'distance_meters',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('employee_location_logs', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

