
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

            // Nomor versi resep untuk setiap menu.
            $table->unsignedInteger('version');

            // Jumlah porsi yang dihasilkan resep ini.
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
            ADD CONSTRAINT recipes_version_check
            CHECK (version > 0)
        ");

        DB::statement("
            ALTER TABLE recipes
            ADD CONSTRAINT recipes_yield_check
            CHECK (yield_portions > 0)
        ");

        DB::statement("
            ALTER TABLE recipes
            ADD CONSTRAINT recipes_status_check
            CHECK (
                status IN ('draft', 'active', 'archived')
            )
        ");

        // Satu menu hanya boleh mempunyai satu resep aktif.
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
