
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("
                ALTER TABLE payments
                DROP CONSTRAINT IF EXISTS payments_method_check
            ");

            DB::statement("
                ALTER TABLE payments
                ADD CONSTRAINT payments_method_check
                CHECK (method IN ('cash', 'qris', 'bank_transfer'))
            ");
        }
    }

    public function down(): void
    {
        $hasBankTransfer = DB::table('payments')
            ->where('method', 'bank_transfer')
            ->exists();

        if ($hasBankTransfer) {
            throw new RuntimeException(
                'Tidak dapat rollback: masih terdapat pembayaran bank transfer.'
            );
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("
                ALTER TABLE payments
                DROP CONSTRAINT IF EXISTS payments_method_check
            ");

            DB::statement("
                ALTER TABLE payments
                ADD CONSTRAINT payments_method_check
                CHECK (method IN ('cash', 'qris'))
            ");
        }
    }
};
