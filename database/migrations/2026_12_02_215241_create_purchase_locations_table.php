
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_locations', function (Blueprint $table) {
            $table->id();

            $table->string('location_code', 30)->unique();
            $table->string('name', 150);
            $table->string('location_type', 50)->nullable();

            $table->text('address')->nullable();

            // Koordinat lokasi pembelian terdaftar.
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);

            // Radius validasi geofence dalam meter.
            $table->unsignedInteger('radius_meters')->default(150);

            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['name', 'is_active']);
        });

        DB::statement("
            ALTER TABLE purchase_locations
            ADD CONSTRAINT purchase_locations_latitude_valid
            CHECK (latitude BETWEEN -90 AND 90)
        ");

        DB::statement("
            ALTER TABLE purchase_locations
            ADD CONSTRAINT purchase_locations_longitude_valid
            CHECK (longitude BETWEEN -180 AND 180)
        ");

        DB::statement("
            ALTER TABLE purchase_locations
            ADD CONSTRAINT purchase_locations_radius_positive
            CHECK (radius_meters > 0)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_locations');
    }
};
