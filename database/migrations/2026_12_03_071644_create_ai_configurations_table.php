
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_configurations', function (Blueprint $table) {
            $table->id();

            // Identitas model.
            // purchase_audit, portion_prediction
            $table->string('model_key', 100);

            // Contoh:
            // capacity_max, waste_buffer_pct,
            // price_threshold, stop_buy
            $table->string('config_key', 100);

            // Nilai konfigurasi JSONB.
            $table->jsonb('config_value');

            $table->text('description')->nullable();

            // Versi konfigurasi.
            $table->unsignedInteger('version')->default(1);

            $table->boolean('is_active')->default(true);

            // Admin yang terakhir memperbarui konfigurasi.
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Satu konfigurasi aktif tersimpan per key.
            $table->unique(
                ['model_key', 'config_key'],
                'ai_configurations_model_key_unique'
            );

            $table->index(
                ['model_key', 'is_active'],
                'ai_configurations_active_index'
            );
        });

        DB::statement("
            ALTER TABLE ai_configurations
            ADD CONSTRAINT ai_configurations_version_positive
            CHECK (version > 0)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_configurations');
    }
};
