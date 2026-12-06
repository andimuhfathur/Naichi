
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingredient_stocks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('ingredient_id')
                ->unique()
                ->constrained('ingredients')
                ->restrictOnDelete();

            // Selalu menggunakan satuan dasar bahan.
            $table->decimal('quantity_on_hand', 14, 3)
                ->default(0);

            $table->timestampTz('last_updated_at')->nullable();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });

        DB::statement("
            ALTER TABLE ingredient_stocks
            ADD CONSTRAINT ingredient_stocks_quantity_valid
            CHECK (quantity_on_hand >= 0)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('ingredient_stocks');
    }
};
