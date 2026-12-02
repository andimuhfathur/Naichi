<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('table_combination_members', function (Blueprint $table) {
            $table->id();

            $table->foreignId('table_combination_id')
                ->constrained('table_combinations')
                ->restrictOnDelete();

            $table->foreignId('cafe_table_id')
                ->constrained('cafe_tables')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique([
                'table_combination_id',
                'cafe_table_id'
            ]);

            $table->index('cafe_table_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('table_combination_members');
    }
};
