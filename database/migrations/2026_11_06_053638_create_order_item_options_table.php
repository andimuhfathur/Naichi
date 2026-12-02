<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('order_item_options', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_item_id')
                ->constrained('order_items')
                ->restrictOnDelete();

            $table->foreignId('menu_option_id')
                ->nullable()
                ->constrained('menu_options')
                ->nullOnDelete();

            // Snapshot pilihan tambahan
            $table->string('option_name_snapshot', 100);
            $table->decimal('additional_price_snapshot', 12, 2)
                ->default(0);

            // Jumlah pilihan yang sama
            $table->smallInteger('quantity')->default(1);

            $table->timestamps();

            $table->index('order_item_id');
        });

        DB::statement("
        ALTER TABLE order_item_options
        ADD CONSTRAINT order_item_options_quantity_check
        CHECK (quantity > 0)
    ");

        DB::statement("
        ALTER TABLE order_item_options
        ADD CONSTRAINT order_item_options_price_check
        CHECK (additional_price_snapshot >= 0)
    ");
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_options');
    }
};
