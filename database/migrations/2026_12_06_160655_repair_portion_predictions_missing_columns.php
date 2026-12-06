
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * Lengkapi kolom hasil prediksi.
         * Semua kolom dibuat nullable agar data lama tetap aman.
         */
        Schema::table('portion_predictions', function (Blueprint $table) {
            if (!Schema::hasColumn(
                'portion_predictions',
                'recommended_total_portions'
            )) {
                $table->decimal(
                    'recommended_total_portions',
                    12,
                    3
                )->nullable();
            }

            if (!Schema::hasColumn(
                'portion_predictions',
                'capacity_limit'
            )) {
                $table->decimal(
                    'capacity_limit',
                    12,
                    3
                )->nullable();
            }

            if (!Schema::hasColumn(
                'portion_predictions',
                'published_at'
            )) {
                $table->dateTimeTz('published_at')->nullable();
            }

            if (!Schema::hasColumn(
                'portion_predictions',
                'configuration_snapshot'
            )) {
                $table->jsonb('configuration_snapshot')->nullable();
            }

            if (!Schema::hasColumn(
                'portion_predictions',
                'model_output'
            )) {
                $table->jsonb('model_output')->nullable();
            }

            if (!Schema::hasColumn(
                'portion_predictions',
                'error_message'
            )) {
                $table->text('error_message')->nullable();
            }
        });

        /*
         * Pastikan validasi nilai prediksi tersedia.
         * Constraint dibuat hanya jika belum ada.
         */
        DB::statement("
            DO $$
            BEGIN
                IF NOT EXISTS (
                    SELECT 1
                    FROM pg_constraint
                    WHERE conname = 'portion_predictions_values_valid'
                      AND conrelid = 'portion_predictions'::regclass
                ) THEN
                    ALTER TABLE portion_predictions
                    ADD CONSTRAINT portion_predictions_values_valid
                    CHECK (
                        (
                            predicted_total_portions IS NULL
                            OR predicted_total_portions >= 0
                        )
                        AND (
                            recommended_total_portions IS NULL
                            OR recommended_total_portions >= 0
                        )
                        AND (
                            capacity_limit IS NULL
                            OR capacity_limit > 0
                        )
                    );
                END IF;
            END
            $$;
        ");

        /*
         * Pastikan index sesuai migration asli.
         */
        DB::statement("
            CREATE INDEX IF NOT EXISTS
            portion_predictions_date_status_index
            ON portion_predictions (target_date, status)
        ");

        DB::statement("
            CREATE INDEX IF NOT EXISTS
            portion_predictions_model_index
            ON portion_predictions (model_name, model_version)
        ");

        DB::statement("
            CREATE INDEX IF NOT EXISTS
            portion_predictions_generated_at_index
            ON portion_predictions (generated_at)
        ");
    }

    public function down(): void
    {
        /*
         * Sengaja tidak menghapus kolom.
         * Migration ini merupakan perbaikan schema database.
         * Penghapusan berisiko menghilangkan data yang sudah tersimpan.
         */
    }
};
