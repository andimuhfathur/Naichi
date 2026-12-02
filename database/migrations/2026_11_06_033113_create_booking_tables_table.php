<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('booking_tables', function (Blueprint $table) {
            $table->id();

            $table->foreignId('booking_id')
                ->constrained('bookings')
                ->cascadeOnDelete();

            $table->foreignId('cafe_table_id')
                ->constrained('cafe_tables')
                ->restrictOnDelete();

            // Kapasitas yang dialokasikan untuk booking ini
            $table->smallInteger('allocated_capacity');

            $table->timestamps();

            $table->unique([
                'booking_id',
                'cafe_table_id'
            ]);

            $table->index('cafe_table_id');
        });

        DB::statement("
        ALTER TABLE booking_tables
        ADD CONSTRAINT booking_tables_capacity_check
        CHECK (allocated_capacity > 0 AND allocated_capacity <= 6)
    ");
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_tables');
    }
};
