
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();

            $table->string('movement_code', 60)->unique();

            $table->foreignId('ingredient_id')
                ->constrained('ingredients')
                ->restrictOnDelete();

            // purchase_receipt, consumption, adjustment, reversal
            $table->string('movement_type', 30);

            // in, out
            $table->string('direction', 10);

            // Selalu positif, dalam satuan dasar.
            $table->decimal('quantity', 14, 3);

            // Snapshot saldo sebelum perubahan.
            $table->decimal('stock_before', 14, 3);

            // Snapshot saldo setelah perubahan.
            $table->decimal('stock_after', 14, 3);

            // Referensi penerimaan pembelian.
            $table->foreignId('purchase_item_id')
                ->nullable()
                ->constrained('purchase_items')
                ->restrictOnDelete();

            // Referensi item pesanan yang mulai diproduksi.
            $table->foreignId('order_item_id')
                ->nullable()
                ->constrained('order_items')
                ->restrictOnDelete();

            // Referensi pergerakan yang dibalik.
            $table->foreignId('reversed_movement_id')
                ->nullable()
                ->constrained('stock_movements')
                ->restrictOnDelete();

            $table->foreignId('performed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('reference_code', 100)->nullable();

            $table->text('notes')->nullable();

            $table->timestampTz('occurred_at');

            $table->timestamps();

            $table->index(
                ['ingredient_id', 'occurred_at'],
                'stock_movements_ingredient_date_index'
            );

            $table->index(
                ['movement_type', 'occurred_at'],
                'stock_movements_type_date_index'
            );

            // Satu purchase item hanya boleh menghasilkan
            // satu penerimaan per bahan.
            $table->unique(
                ['purchase_item_id', 'ingredient_id'],
                'stock_movements_purchase_ingredient_unique'
            );

            // Satu order item tidak boleh mengurangi
            // bahan yang sama dua kali.
            $table->unique(
                ['order_item_id', 'ingredient_id'],
                'stock_movements_order_ingredient_unique'
            );

            // Satu movement hanya boleh dibalik sekali.
            $table->unique(
                'reversed_movement_id',
                'stock_movements_reversal_unique'
            );
        });

        DB::statement("
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_quantity_positive
            CHECK (quantity > 0)
        ");

        DB::statement("
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_direction_valid
            CHECK (direction IN ('in', 'out'))
        ");

        DB::statement("
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_balance_valid
            CHECK (
                stock_before >= 0
                AND stock_after >= 0
                AND (
                    (direction = 'in'
                        AND stock_after = stock_before + quantity)
                    OR
                    (direction = 'out'
                        AND stock_after = stock_before - quantity)
                )
            )
        ");

        DB::statement("
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_type_direction_valid
            CHECK (
                (movement_type IN ('purchase_receipt', 'reversal')
                    AND direction = 'in')
                OR
                (movement_type = 'consumption'
                    AND direction = 'out')
                OR
                movement_type = 'adjustment'
            )
        ");

        DB::statement("
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_reversal_valid
            CHECK (
                (movement_type = 'reversal'
                    AND reversed_movement_id IS NOT NULL)
                OR
                (movement_type <> 'reversal'
                    AND reversed_movement_id IS NULL)
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
