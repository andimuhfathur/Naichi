<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('menu_option_groups', function (Blueprint $table) {
            $table->id();

            $table->foreignId('menu_id')
                ->constrained('menus')
                ->restrictOnDelete();

            $table->string('name', 100);

            $table->boolean('is_required')->default(false);

            $table->smallInteger('min_select')->default(0);
            $table->smallInteger('max_select')->default(1);

            $table->integer('sort_order')->default(0);

            $table->timestamps();

            $table->unique(['menu_id', 'name']);
        });

        DB::statement("
        ALTER TABLE menu_option_groups
        ADD CONSTRAINT menu_option_groups_selection_check
        CHECK (
            min_select >= 0
            AND max_select >= 1
            AND min_select <= max_select
        )
    ");
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_option_groups');
    }
};
