<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Repair additive schema drift on databases where the original
     * create_purchases migration had already been recorded before its
     * merchant snapshot columns were added to the migration source.
     * Existing purchase rows are preserved; merchant_status defaults to normal.
     */
    public function up(): void
    {
        if (!Schema::hasTable('purchases')) {
            return;
        }

        $addMerchantCode = !Schema::hasColumn('purchases', 'merchant_code');
        $addMerchantStatus = !Schema::hasColumn('purchases', 'merchant_status');

        if ($addMerchantCode || $addMerchantStatus) {
            Schema::table('purchases', function (Blueprint $table) use ($addMerchantCode, $addMerchantStatus) {
                if ($addMerchantCode) {
                    $table->string('merchant_code', 30)->nullable();
                }

                if ($addMerchantStatus) {
                    $table->string('merchant_status', 20)->default('normal');
                }
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE INDEX IF NOT EXISTS purchases_merchant_code_purchased_at_index ON purchases (merchant_code, purchased_at)');

            $constraintExists = DB::selectOne("SELECT 1 FROM pg_constraint WHERE conname = 'purchases_merchant_status_valid' AND conrelid = 'purchases'::regclass");
            if (!$constraintExists) {
                DB::statement("ALTER TABLE purchases ADD CONSTRAINT purchases_merchant_status_valid CHECK (merchant_status IN ('prioritas', 'normal', 'blacklist'))");
            }
        } else {
            // Non-PostgreSQL drivers receive the missing columns above. The
            // production schema and check constraint are PostgreSQL-specific.
            Schema::table('purchases', function (Blueprint $table) {
                // Intentionally no duplicate index creation on unknown drivers.
            });
        }
    }

    public function down(): void
    {
        // Intentionally irreversible: this migration repairs production schema
        // drift and dropping the repaired columns would destroy purchase history.
    }
};
