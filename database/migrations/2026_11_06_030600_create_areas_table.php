<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    
public function up(): void
{
    Schema::create('areas', function (Blueprint $table) {
        $table->id();

        $table->string('name', 100);
        $table->smallInteger('floor_number');
        $table->text('description')->nullable();

        $table->integer('sort_order')->default(0);
        $table->boolean('is_active')->default(true);

        $table->timestamps();

        $table->unique(['floor_number', 'name']);
    });

    DB::statement('ALTER TABLE areas ADD CONSTRAINT areas_floor_number_check CHECK (floor_number > 0)');
}

public function down(): void
{
    Schema::dropIfExists('areas');
}

};
