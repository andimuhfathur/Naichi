
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portion_prediction_items', function (Blueprint $table) {
            if (!Schema::hasColumn(
                'portion_prediction_items',
                'menu_snapshot'
            )) {
                $table->jsonb('menu_snapshot')->nullable();
            }

            if (!Schema::hasColumn(
                'portion_prediction_items',
                'recipe_snapshot'
            )) {
                $table->jsonb('recipe_snapshot')->nullable();
            }
        });
    }

    public function down(): void
    {
        /*
         * Tidak menghapus kolom untuk melindungi
         * snapshot prediksi yang mungkin sudah tersimpan.
         */
    }
};
