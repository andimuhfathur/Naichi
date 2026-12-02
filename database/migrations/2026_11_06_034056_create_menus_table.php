<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();

            $table->foreignId('category_id')
                ->constrained('menu_categories')
                ->restrictOnDelete();

            $table->string('name', 150);
            $table->text('description')->nullable();

            $table->decimal('price', 12, 2);

            $table->string('image_path')->nullable();

            // Ketersediaan untuk dipesan saat ini
            $table->boolean('is_available')->default(true);

            // Status menu dalam katalog
            $table->boolean('is_active')->default(true);

            $table->string('unavailable_reason', 255)->nullable();

            $table->foreignId('availability_updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestampTz('availability_updated_at')->nullable();

            $table->timestamps();

            $table->index('category_id');
            $table->index(['is_active', 'is_available']);
        });

        DB::statement("
        ALTER TABLE menus
        ADD CONSTRAINT menus_price_check
        CHECK (price >= 0)
    ");
    }

    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
