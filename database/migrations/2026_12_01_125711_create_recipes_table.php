
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('menu_id')
                ->constrained('menus')
                ->restrictOnDelete();

            $table->unsignedInteger('version')->default(1);

            // Jumlah porsi yang dihasilkan resep.
            $table->decimal('yield_portions', 12, 3)
                ->default(1);

            // draft, active, archived
            $table->string('status', 20)->default('draft');

            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                ['menu_id', 'version'],
                'recipes_menu_version_unique'
            );

            $table->index(['menu_id', 'status']);
        });

        DB::statement("
            ALTER TABLE recipes
            ADD CONSTRAINT recipes_yield_positive
            CHECK (yield_portions > 0)
        ");

        // Satu resep aktif untuk satu menu.
        DB::statement("
            CREATE UNIQUE INDEX recipes_one_active_per_menu
            ON recipes (menu_id)
            WHERE status = 'active'
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('recipes');
    }
};
