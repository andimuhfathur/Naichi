<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('table_sessions', function (Blueprint $table) {
            $table->id();

            // NULL untuk sesi walk-in
            $table->foreignId('booking_id')
                ->nullable()
                ->unique()
                ->constrained('bookings')
                ->restrictOnDelete();

            $table->string('session_code', 30)->unique();

            $table->timestampTz('started_at');
            $table->timestampTz('ended_at')->nullable();

            $table->string('status', 20)->default('active');

            $table->timestamps();

            $table->index(['status', 'started_at']);
        });

        DB::statement("
        ALTER TABLE table_sessions
        ADD CONSTRAINT table_sessions_status_check
        CHECK (status IN ('active', 'completed', 'cancelled'))
    ");

        DB::statement("
        ALTER TABLE table_sessions
        ADD CONSTRAINT table_sessions_time_check
        CHECK (ended_at IS NULL OR ended_at >= started_at)
    ");
    }

    public function down(): void
    {
        Schema::dropIfExists('table_sessions');
    }
};
