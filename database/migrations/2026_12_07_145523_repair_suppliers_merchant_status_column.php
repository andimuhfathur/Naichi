<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('suppliers', 'merchant_status')) {
            Schema::table('suppliers', function (Blueprint $table) {
                $table->string('merchant_status', 20)
                    ->default('normal');
            });
        }

        DB::statement("
            CREATE INDEX IF NOT EXISTS suppliers_merchant_status_index
            ON suppliers (merchant_status)
        ");

        $constraintExists = DB::selectOne("
            SELECT 1
            FROM pg_constraint
            WHERE conname = 'suppliers_merchant_status_valid'
              AND conrelid = 'suppliers'::regclass
        ");

        if (!$constraintExists) {
            DB::statement("
                ALTER TABLE suppliers
                ADD CONSTRAINT suppliers_merchant_status_valid
                CHECK (
                    merchant_status IN (
                        'prioritas',
                        'normal',
                        'blacklist'
                    )
                )
            ");
        }
    }

    public function down(): void
    {
        // Tidak menghapus kolom atau constraint.
        // Data pemasok production harus tetap aman.
    }
};

