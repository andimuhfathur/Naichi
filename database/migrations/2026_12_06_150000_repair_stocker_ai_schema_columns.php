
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
         * 1. Perbaiki purchases.received_by
         */
        if (!Schema::hasColumn('purchases', 'received_by')) {
            Schema::table('purchases', function (Blueprint $table) {
                $table->foreignId('received_by')->nullable();
            });
        }

        // Pastikan foreign key tersedia.
        DB::statement("
            DO $$
            BEGIN
                IF NOT EXISTS (
                    SELECT 1
                    FROM pg_constraint
                    WHERE conname = 'purchases_received_by_foreign'
                      AND conrelid = 'purchases'::regclass
                ) THEN
                    ALTER TABLE purchases
                    ADD CONSTRAINT purchases_received_by_foreign
                    FOREIGN KEY (received_by)
                    REFERENCES users(id)
                    ON DELETE RESTRICT;
                END IF;
            END
            $$
        ");

        /*
         * 2. Perbaiki portion_predictions.predicted_total_portions
         */
        if (!Schema::hasColumn(
            'portion_predictions',
            'predicted_total_portions'
        )) {
            Schema::table('portion_predictions', function (Blueprint $table) {
                $table->decimal(
                    'predicted_total_portions',
                    12,
                    3
                )->nullable();
            });
        }

        // Pastikan nilai prediksi tidak negatif.
        DB::statement("
            DO $$
            BEGIN
                IF NOT EXISTS (
                    SELECT 1
                    FROM pg_constraint
                    WHERE conname =
                        'portion_predictions_predicted_total_nonnegative'
                      AND conrelid = 'portion_predictions'::regclass
                ) THEN
                    ALTER TABLE portion_predictions
                    ADD CONSTRAINT
                    portion_predictions_predicted_total_nonnegative
                    CHECK (
                        predicted_total_portions IS NULL
                        OR predicted_total_portions >= 0
                    );
                END IF;
            END
            $$
        ");
    }

    public function down(): void
    {
        /*
         * Migration perbaikan schema ini sengaja tidak menghapus
         * kolom atau constraint saat rollback untuk melindungi
         * data yang mungkin sudah digunakan aplikasi.
         */
    }
};
