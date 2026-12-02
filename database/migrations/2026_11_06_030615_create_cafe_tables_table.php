<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{


    public function up(): void
    {
        Schema::create('cafe_tables', function (Blueprint $table) {
            $table->id();

            $table->foreignId('area_id')
                ->constrained('areas')
                ->restrictOnDelete();

            $table->string('table_code', 20)->unique();
            $table->smallInteger('capacity');

            // Koordinat untuk denah meja 2D
            $table->decimal('position_x', 8, 2);
            $table->decimal('position_y', 8, 2);
            $table->decimal('rotation', 5, 2)->default(0);

            // Meja tambahan di koridor tetap bisa digunakan walk-in
            $table->boolean('is_reservable')->default(true);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index('area_id');
            $table->index(['is_active', 'is_reservable']);
        });

        DB::statement('ALTER TABLE cafe_tables ADD CONSTRAINT cafe_tables_capacity_check CHECK (capacity > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('cafe_tables');
    }
};
