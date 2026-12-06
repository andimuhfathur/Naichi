<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        DB::table('roles')->updateOrInsert(['name' => 'stocker'], ['description' => 'Petugas pengelolaan persediaan dan penyesuaian stok', 'created_at' => now(), 'updated_at' => now()]);
        Schema::create('stock_shortages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_id')->constrained('ingredients')->restrictOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained('order_items')->restrictOnDelete();
            // stock_movements has a legacy unprefixed migration that sorts later.
            // The FK is attached by the final stock migration once the table exists.
            $table->foreignId('stock_movement_id')->nullable();
            $table->decimal('shortage_quantity', 14, 3);
            $table->decimal('remaining_quantity', 14, 3);
            $table->string('status', 20)->default('open'); // open, partially_fulfilled, fulfilled
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['ingredient_id', 'status']);
        });
        if (DB::getDriverName() === 'pgsql') DB::statement("ALTER TABLE stock_shortages ADD CONSTRAINT stock_shortages_quantity_positive CHECK (shortage_quantity > 0)");
    }
    public function down(): void
    {
        Schema::dropIfExists('stock_shortages');
        DB::table('roles')->where('name', 'stocker')->delete();
    }
};
