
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

            $table->string('unit_code', 20)->unique();
            $table->string('name', 50);
            $table->string('symbol', 15);

            // mass, volume, count
            $table->string('dimension', 20);

            // Faktor terhadap satuan kanonis dimensinya.
            $table->decimal('conversion_factor', 14, 6);

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });

        DB::statement("
            ALTER TABLE ingredient_units
            ADD CONSTRAINT ingredient_units_dimension_check
            CHECK (dimension IN ('mass', 'volume', 'count'))
        ");

        DB::statement("
            ALTER TABLE ingredient_units
            ADD CONSTRAINT ingredient_units_factor_check
            CHECK (conversion_factor > 0)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('ingredient_units');
    }
};

