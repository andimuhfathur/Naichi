<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('menu_options', function (Blueprint $table) {
            $table->id();

            $table->foreignId('menu_option_group_id')
                ->constrained('menu_option_groups')
                ->restrictOnDelete();

            $table->string('name', 100);

            $table->decimal('additional_price', 12, 2)->default(0);

            $table->boolean('is_available')->default(true);

            $table->integer('sort_order')->default(0);

            $table->timestamps();

            $table->unique(['menu_option_group_id', 'name']);
        });

        DB::statement("
        ALTER TABLE menu_options
        ADD CONSTRAINT menu_options_additional_price_check
        CHECK (additional_price >= 0)
    ");
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_options');
    }
};
