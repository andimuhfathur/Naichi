
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portion_prediction_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('portion_prediction_id')
                ->constrained('portion_predictions')
                ->restrictOnDelete();

            $table->foreignId('menu_id')
                ->constrained('menus')
                ->restrictOnDelete();

            $table->foreignId('recipe_id')
                ->nullable()
                ->constrained('recipes')
                ->nullOnDelete();

            // Snapshot identitas menu dan resep.
            $table->jsonb('menu_snapshot')->nullable();

            $table->jsonb('recipe_snapshot')->nullable();

            // Prediksi jumlah porsi.
            $table->decimal('predicted_portions', 12, 3);

            // Kapasitas maksimum menu.
            $table->decimal('max_capacity_portions', 12, 3)
                ->nullable();

            // Rekomendasi jumlah produksi.
            $table->decimal('recommended_portions', 12, 3)
                ->nullable();

            // Snapshot kebutuhan bahan dari BOM.
            $table->jsonb('ingredient_requirements')->nullable();

            // normal, warning, shortage, over_capacity
            $table->string('condition_status', 30)
                ->default('normal');

            // Jumlah aktual setelah operasional.
            $table->decimal('actual_portions', 12, 3)
                ->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(
                ['portion_prediction_id', 'menu_id'],
                'portion_prediction_menu_unique'
            );

            $table->index('menu_id');

            $table->index('recipe_id');
        });

        DB::statement("
            ALTER TABLE portion_prediction_items
            ADD CONSTRAINT portion_prediction_condition_valid
            CHECK (
                condition_status IN (
                    'normal',
                    'warning',
                    'shortage',
                    'over_capacity'
                )
            )
        ");

        DB::statement("
            ALTER TABLE portion_prediction_items
            ADD CONSTRAINT portion_prediction_quantities_valid
            CHECK (
                predicted_portions >= 0
                AND
                (
                    max_capacity_portions IS NULL
                    OR max_capacity_portions > 0
                )
                AND
                (
                    recommended_portions IS NULL
                    OR recommended_portions >= 0
                )
                AND
                (
                    actual_portions IS NULL
                    OR actual_portions >= 0
                )
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('portion_prediction_items');
    }
};
