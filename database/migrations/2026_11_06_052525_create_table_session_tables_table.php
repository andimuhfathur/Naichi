<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('table_session_tables', function (Blueprint $table) {
            $table->id();

            $table->foreignId('table_session_id')
                ->constrained('table_sessions')
                ->restrictOnDelete();

            $table->foreignId('cafe_table_id')
                ->constrained('cafe_tables')
                ->restrictOnDelete();

            // NULL berarti meja masih digunakan sesi tersebut
            $table->timestampTz('released_at')->nullable();

            $table->timestamps();

            $table->unique([
                'table_session_id',
                'cafe_table_id'
            ]);

            $table->index('cafe_table_id');
        });

        // Satu meja hanya boleh terikat ke satu sesi aktif
        DB::statement("
        CREATE UNIQUE INDEX uq_active_table_session
        ON table_session_tables (cafe_table_id)
        WHERE released_at IS NULL
    ");
    }

    public function down(): void
    {
        Schema::dropIfExists('table_session_tables');
    }
};
