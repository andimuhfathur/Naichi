
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('purchase_id')
                ->constrained('purchases')
                ->restrictOnDelete();

            $table->foreignId('ingredient_id')
                ->constrained('ingredients')
                ->restrictOnDelete();

            // Jumlah yang diklaim dalam satuan pembelian.
            $table->decimal('quantity', 14, 3);

            // Jumlah yang diterima dalam satuan pembelian.
            // NULL berarti belum diverifikasi.
            $table->decimal('received_quantity', 14, 3)
                ->nullable();

            // Jumlah aktual yang diterima dalam satuan dasar bahan.
            // Contoh: 24.500 KG.
            $table->decimal('received_base_quantity', 14, 3)
                ->nullable();

            // Snapshot satuan pembelian.
            $table->string('purchase_unit_name', 50);

            // Konversi satu satuan pembelian ke satuan dasar.
            // Contoh: 1 karung = 25 KG.
            $table->decimal('base_quantity_per_unit', 14, 6);

            // Harga per satuan pembelian.
            $table->decimal('unit_price', 14, 2);

            // quantity * unit_price.
            $table->decimal('subtotal', 14, 2);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['ingredient_id', 'purchase_id']);
        });

        DB::statement("
            ALTER TABLE purchase_items
            ADD CONSTRAINT purchase_items_quantity_positive
            CHECK (quantity > 0)
        ");

        DB::statement("
            ALTER TABLE purchase_items
            ADD CONSTRAINT purchase_items_received_valid
            CHECK (
                received_quantity IS NULL
                OR received_quantity >= 0
            )
        ");

        DB::statement("
            ALTER TABLE purchase_items
            ADD CONSTRAINT purchase_items_received_base_valid
            CHECK (
                received_base_quantity IS NULL
                OR received_base_quantity >= 0
            )
        ");

        DB::statement("
            ALTER TABLE purchase_items
            ADD CONSTRAINT purchase_items_conversion_positive
            CHECK (base_quantity_per_unit > 0)
        ");

        DB::statement("
            ALTER TABLE purchase_items
            ADD CONSTRAINT purchase_items_price_valid
            CHECK (
                unit_price >= 0
                AND subtotal >= 0
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_items');
    }
};
