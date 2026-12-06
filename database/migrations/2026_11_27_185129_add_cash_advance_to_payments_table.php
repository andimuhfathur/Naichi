
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('cash_advance_id')
                ->nullable()
                ->constrained('cash_advances')
                ->restrictOnDelete();
        });

        // Satu kasbon hanya boleh memiliki satu payment.
        // Partial index didukung PostgreSQL dan SQLite.
        DB::statement("
            CREATE UNIQUE INDEX payments_cash_advance_unique
            ON payments (cash_advance_id)
            WHERE cash_advance_id IS NOT NULL
        ");

        // Constraint CHECK menggunakan sintaks PostgreSQL.
        // SQLite tidak mendukung DROP CONSTRAINT / ADD CONSTRAINT.
        if (DB::getDriverName() === 'pgsql') {

            DB::statement("
                ALTER TABLE payments
                DROP CONSTRAINT IF EXISTS payments_target_check
            ");

            DB::statement("
                ALTER TABLE payments
                ADD CONSTRAINT payments_target_check
                CHECK (
                    (
                        booking_id IS NOT NULL
                        AND settlement_id IS NULL
                        AND cash_advance_id IS NULL
                        AND purpose = 'booking_dp'
                    )
                    OR
                    (
                        booking_id IS NULL
                        AND settlement_id IS NOT NULL
                        AND cash_advance_id IS NULL
                        AND purpose = 'settlement_payment'
                    )
                    OR
                    (
                        booking_id IS NULL
                        AND settlement_id IS NULL
                        AND cash_advance_id IS NOT NULL
                        AND purpose = 'kasbon_settlement'
                    )
                )
            ");

            DB::statement("
                ALTER TABLE payments
                DROP CONSTRAINT IF EXISTS payments_method_check
            ");

            DB::statement("
                ALTER TABLE payments
                ADD CONSTRAINT payments_method_check
                CHECK (
                    method IN (
                        'cash',
                        'qris',
                        'bank_transfer',
                        'internal'
                    )
                )
            ");
        }
    }

    public function down(): void
    {
        $hasCashAdvancePayments = DB::table('payments')
            ->whereNotNull('cash_advance_id')
            ->exists();

        if ($hasCashAdvancePayments) {
            throw new RuntimeException(
                'Tidak dapat rollback: masih terdapat pembayaran kasbon.'
            );
        }

        if (DB::getDriverName() === 'pgsql') {

            DB::statement("
                ALTER TABLE payments
                DROP CONSTRAINT IF EXISTS payments_target_check
            ");

            DB::statement("
                ALTER TABLE payments
                ADD CONSTRAINT payments_target_check
                CHECK (
                    (
                        booking_id IS NOT NULL
                        AND settlement_id IS NULL
                        AND purpose = 'booking_dp'
                    )
                    OR
                    (
                        booking_id IS NULL
                        AND settlement_id IS NOT NULL
                        AND purpose = 'settlement_payment'
                    )
                )
            ");

            DB::statement("
                ALTER TABLE payments
                DROP CONSTRAINT IF EXISTS payments_method_check
            ");

            DB::statement("
                ALTER TABLE payments
                ADD CONSTRAINT payments_method_check
                CHECK (
                    method IN ('cash', 'qris', 'bank_transfer')
                )
            ");
        }

        DB::statement("
            DROP INDEX IF EXISTS payments_cash_advance_unique
        ");

        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cash_advance_id');
        });
    }
};
