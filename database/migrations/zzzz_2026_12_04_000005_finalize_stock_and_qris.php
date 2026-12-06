<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // This migration intentionally sorts after create_stock_movements_table.php.
        if (DB::getDriverName() === 'pgsql' && Schema::hasTable('stock_movements')) {
            DB::statement('ALTER TABLE stock_movements DROP CONSTRAINT IF EXISTS stock_movements_balance_valid');
            DB::statement('DROP INDEX IF EXISTS stock_movements_purchase_ingredient_unique');

            if (!Schema::hasColumn('stock_movements', 'goods_receipt_item_id')) {
                Schema::table('stock_movements', function (Blueprint $table) {
                    $table->foreignId('goods_receipt_item_id')->nullable()
                        ->constrained('goods_receipt_items')->restrictOnDelete();
                });
            }

            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS stock_movements_receipt_item_ingredient_unique ON stock_movements (goods_receipt_item_id, ingredient_id) WHERE goods_receipt_item_id IS NOT NULL');

            // Attach the optional stock-movement reference after the legacy
            // stock_movements table exists (required for clean migration order).
            if (Schema::hasTable('stock_shortages') && Schema::hasColumn('stock_shortages', 'stock_movement_id')) {
                $shortageFkExists = DB::selectOne("SELECT 1 FROM pg_constraint WHERE conname = 'stock_shortages_stock_movement_id_foreign' AND conrelid = 'stock_shortages'::regclass");
                if (!$shortageFkExists) {
                    Schema::table('stock_shortages', function (Blueprint $table) {
                        $table->foreign('stock_movement_id', 'stock_shortages_stock_movement_id_foreign')
                            ->references('id')->on('stock_movements')->restrictOnDelete();
                    });
                }
            }

            // Negative stock is an explicit Naichi policy. Keep arithmetic consistency,
            // but do not reject balances below zero.
            DB::statement("ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_balance_valid CHECK ((direction = 'in' AND stock_after = stock_before + quantity) OR (direction = 'out' AND stock_after = stock_before - quantity))");
            DB::statement('ALTER TABLE ingredient_stocks DROP CONSTRAINT IF EXISTS ingredient_stocks_quantity_valid');
        }

        if (Schema::hasTable('goods_receipts') && !Schema::hasColumn('goods_receipts', 'idempotency_key')) {
            Schema::table('goods_receipts', function (Blueprint $table) {
                $table->string('idempotency_key', 128)->nullable()->unique();
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                if (!Schema::hasColumn('payments', 'qris_url')) $table->text('qris_url')->nullable();
                if (!Schema::hasColumn('payments', 'qr_string')) $table->text('qr_string')->nullable();
                if (!Schema::hasColumn('payments', 'midtrans_transaction_id')) $table->string('midtrans_transaction_id', 150)->nullable();
                if (!Schema::hasColumn('payments', 'payment_expires_at')) $table->timestampTz('payment_expires_at')->nullable();
                if (!Schema::hasColumn('payments', 'provider_response')) $table->jsonb('provider_response')->nullable();
            });
            if (DB::getDriverName() === 'pgsql') {
                DB::statement('CREATE INDEX IF NOT EXISTS payments_midtrans_transaction_id_index ON payments (midtrans_transaction_id)');
                DB::statement('CREATE INDEX IF NOT EXISTS payments_qris_expiry_index ON payments (status, payment_expires_at)');
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('goods_receipts') && Schema::hasColumn('goods_receipts', 'idempotency_key')) {
            Schema::table('goods_receipts', function (Blueprint $table) {
                $table->dropUnique(['idempotency_key']);
                $table->dropColumn('idempotency_key');
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                foreach (['qris_url', 'qr_string', 'midtrans_transaction_id', 'payment_expires_at', 'provider_response'] as $column) {
                    if (Schema::hasColumn('payments', $column)) $table->dropColumn($column);
                }
            });
        }

        if (DB::getDriverName() === 'pgsql' && Schema::hasTable('stock_movements')) {
            DB::statement('DROP INDEX IF EXISTS stock_movements_receipt_item_ingredient_unique');
            // Do not restore non-negative stock constraints during rollback because
            // legitimate negative balances may already have been recorded.
        }
    }
};
