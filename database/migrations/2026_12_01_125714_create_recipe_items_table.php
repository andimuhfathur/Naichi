
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipe_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('recipe_id')
                ->constrained('recipes')
                ->restrictOnDelete();

            $table->foreignId('ingredient_id')
                ->constrained('ingredients')
                ->restrictOnDelete();

            // Jumlah bahan untuk yield resep.
            // Menggunakan satuan dasar ingredient.
            $table->decimal('quantity_required', 14, 6);

            // Persentase bahan yang diperkirakan terbuang.
            $table->decimal('waste_percentage', 5, 2)
                ->default(0);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(
                ['recipe_id', 'ingredient_id'],
                'recipe_items_recipe_ingredient_unique'
            );

            $table->index('ingredient_id');
        });

        DB::statement("
            ALTER TABLE recipe_items
            ADD CONSTRAINT recipe_items_quantity_positive
            CHECK (quantity_required > 0)
        ");

        DB::statement("
            ALTER TABLE recipe_items
            ADD CONSTRAINT recipe_items_waste_valid
            CHECK (
                waste_percentage >= 0
                AND waste_percentage <= 100
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('recipe_items');
    }
};
