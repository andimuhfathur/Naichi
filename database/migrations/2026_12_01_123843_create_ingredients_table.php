
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();

            // Kode bahan harus konsisten dengan kontrak AI.
            $table->string('ingredient_code', 50)->unique();

            $table->string('name', 150);

            $table->string('category', 100)->nullable();

            // Satuan dasar stok bahan.
            $table->foreignId('base_unit_id')
                ->constrained('ingredient_units')
                ->restrictOnDelete();

            // Batas minimum stok dalam satuan dasar.
            $table->decimal('minimum_stock', 14, 3)
                ->default(0);

            $table->text('description')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['name', 'is_active']);
            $table->index('category');
        });

        DB::statement("
            ALTER TABLE ingredients
            ADD CONSTRAINT ingredients_minimum_stock_valid
            CHECK (minimum_stock >= 0)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('ingredients');
    }
};
