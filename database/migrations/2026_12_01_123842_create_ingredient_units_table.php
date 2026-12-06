
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingredient_units', function (Blueprint $table) {
            $table->id();

            $table->string('unit_code', 30)->unique();
            $table->string('name', 100);
            $table->string('symbol', 20);

            // weight, volume, count
            $table->string('dimension', 20);

            // Konversi ke unit referensi dimensinya.
            $table->decimal('conversion_factor', 14, 8);

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['dimension', 'is_active']);
        });

        DB::statement("
            ALTER TABLE ingredient_units
            ADD CONSTRAINT ingredient_units_conversion_positive
            CHECK (conversion_factor > 0)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('ingredient_units');
    }
};
