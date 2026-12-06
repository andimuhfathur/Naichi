
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portion_predictions', function (Blueprint $table) {
            $table->id();

            $table->string('prediction_code', 50)->unique();

            // Tanggal operasional yang diprediksi.
            $table->date('target_date');

            // Identitas model.
            $table->string('model_name', 100)
                ->default('portion_prediction');

            $table->string('model_version', 50)->nullable();

            // pending, completed, failed, published, superseded
            $table->string('status', 20)->default('pending');

            // Hasil prediksi agregat harian.
            $table->decimal('predicted_total_portions', 12, 3)
                ->nullable();

            // Jumlah porsi yang direkomendasikan.
            $table->decimal('recommended_total_portions', 12, 3)
                ->nullable();

            // Snapshot kapasitas maksimum.
            $table->decimal('capacity_limit', 12, 3)->nullable();

            // Pegawai yang menjalankan prediksi.
            $table->foreignId('generated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTimeTz('generated_at')->nullable();

            // Waktu hasil dipublikasikan ke operasional.
            $table->dateTimeTz('published_at')->nullable();

            // Snapshot seluruh fitur input model.
            $table->jsonb('input_snapshot')->nullable();

            // Snapshot konfigurasi saat prediksi.
            $table->jsonb('configuration_snapshot')->nullable();

            // Respons asli FastAPI.
            $table->jsonb('model_output')->nullable();

            // Ringkasan hasil untuk dashboard.
            $table->jsonb('output_summary')->nullable();

            // Pesan error jika prediksi gagal.
            $table->text('error_message')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(
                ['target_date', 'status'],
                'portion_predictions_date_status_index'
            );

            $table->index(
                ['model_name', 'model_version'],
                'portion_predictions_model_index'
            );

            $table->index('generated_at');
        });

        DB::statement("
            ALTER TABLE portion_predictions
            ADD CONSTRAINT portion_predictions_status_valid
            CHECK (
                status IN (
                    'pending',
                    'completed',
                    'failed',
                    'published',
                    'superseded'
                )
            )
        ");

        DB::statement("
            ALTER TABLE portion_predictions
            ADD CONSTRAINT portion_predictions_values_valid
            CHECK (
                (predicted_total_portions IS NULL
                    OR predicted_total_portions >= 0)
                AND
                (recommended_total_portions IS NULL
                    OR recommended_total_portions >= 0)
                AND
                (capacity_limit IS NULL
                    OR capacity_limit > 0)
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('portion_predictions');
    }
};
