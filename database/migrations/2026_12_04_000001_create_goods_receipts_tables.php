<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('goods_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_code', 60)->unique();
            $table->foreignId('purchase_id')->constrained('purchases')->restrictOnDelete();
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('received_at');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['purchase_id', 'received_at']);
        }); 

        Schema::create('goods_receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goods_receipt_id')->constrained('goods_receipts')->restrictOnDelete();
            $table->foreignId('purchase_item_id')->constrained('purchase_items')->restrictOnDelete();
            $table->decimal('received_quantity', 14, 3);
            $table->decimal('received_base_quantity', 14, 3);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['purchase_item_id', 'goods_receipt_id']);
        });

        // stock_movements is created by a legacy unprefixed migration whose
        // filename sorts after timestamped migrations. On a fresh install it
        // does not exist yet; zzzz_finalize_stock_and_qris attaches these links
        // after create_stock_movements_table has run.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE goods_receipt_items ADD CONSTRAINT goods_receipt_items_quantity_positive CHECK (received_quantity > 0 AND received_base_quantity > 0)");
        }

        if (Schema::hasTable('stock_movements')) {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement('ALTER TABLE ingredient_stocks DROP CONSTRAINT IF EXISTS ingredient_stocks_quantity_valid');
                DB::statement('ALTER TABLE stock_movements DROP CONSTRAINT IF EXISTS stock_movements_balance_valid');
                DB::statement('ALTER TABLE stock_movements DROP CONSTRAINT IF EXISTS stock_movements_purchase_ingredient_unique');
                if (!Schema::hasColumn('stock_movements', 'goods_receipt_item_id')) {
                    Schema::table('stock_movements', function (Blueprint $table) {
                        $table->foreignId('goods_receipt_item_id')->nullable()->constrained('goods_receipt_items')->restrictOnDelete();
                    });
                }
                DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS stock_movements_receipt_item_ingredient_unique ON stock_movements (goods_receipt_item_id, ingredient_id) WHERE goods_receipt_item_id IS NOT NULL');
                DB::statement("ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_balance_valid CHECK ((direction = 'in' AND stock_after = stock_before + quantity) OR (direction = 'out' AND stock_after = stock_before - quantity))");
            } else {
                Schema::table('stock_movements', function (Blueprint $table) {
                    if (Schema::hasColumn('stock_movements', 'purchase_item_id')) {
                        $table->dropUnique('stock_movements_purchase_ingredient_unique');
                    }
                    if (!Schema::hasColumn('stock_movements', 'goods_receipt_item_id')) {
                        $table->foreignId('goods_receipt_item_id')->nullable()->constrained('goods_receipt_items')->restrictOnDelete();
                    }
                });
            }
        }

    }

    public function down(): void
    {
        if (Schema::hasColumn('stock_movements', 'goods_receipt_item_id')) {
            Schema::table('stock_movements', function (Blueprint $table) {
                $table->dropConstrainedForeignId('goods_receipt_item_id');
            });
        }
        Schema::dropIfExists('goods_receipt_items');
        Schema::dropIfExists('goods_receipts');
        // Tidak mengembalikan constraint stok non-negatif: data negatif mungkin sudah ada.
    }
};
