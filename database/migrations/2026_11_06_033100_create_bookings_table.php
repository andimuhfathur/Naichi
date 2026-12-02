<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();

            // NULL jika booking dibuat langsung oleh pelanggan
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Kelompok meja yang dipilih pelanggan
            $table->foreignId('table_combination_id')
                ->nullable()
                ->constrained('table_combinations')
                ->nullOnDelete();

            $table->string('booking_code', 30)->unique();

            // Informasi pelanggan
            $table->string('customer_name', 150);
            $table->string('customer_phone', 25);
            $table->string('customer_email', 255)->nullable();

            // Jadwal reservasi
            $table->timestampTz('starts_at');
            $table->timestampTz('slot_end_at')->nullable();

            $table->smallInteger('party_size');

            // Status reservasi
            $table->string('status', 30)->default('pending_payment');

            // Batas waktu hold 10 menit
            $table->timestampTz('expires_at')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['starts_at', 'status']);
            $table->index(['table_combination_id', 'starts_at']);
            $table->index('customer_phone');
        });

        DB::statement("
        ALTER TABLE bookings
        ADD CONSTRAINT bookings_party_size_check
        CHECK (party_size > 0)
    ");

        DB::statement("
        ALTER TABLE bookings
        ADD CONSTRAINT bookings_slot_time_check
        CHECK (slot_end_at IS NULL OR slot_end_at > starts_at)
    ");
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
