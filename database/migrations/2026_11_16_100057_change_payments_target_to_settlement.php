
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tambahkan relasi settlement.
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('settlement_id')
                ->nullable()
                ->constrained('session_settlements')
                ->restrictOnDelete();
        });

        // Constraint bernama hanya dikelola melalui PostgreSQL.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("
                ALTER TABLE payments
                DROP CONSTRAINT IF EXISTS payments_target_check
            ");
        }

        // Hapus index dan foreign key order lama.
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['order_id', 'status']);
            $table->dropConstrainedForeignId('order_id');

            $table->index(['settlement_id', 'status']);
        });

        // Aturan target pembayaran yang baru.
        if (DB::getDriverName() === 'pgsql') {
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
        }
    }

    public function down(): void
    {
        // Rollback tidak boleh menghilangkan data settlement.
        $hasSettlementPayments = DB::table('payments')
            ->whereNotNull('settlement_id')
            ->exists();

        if ($hasSettlementPayments) {
            throw new RuntimeException(
                'Tidak dapat rollback: masih terdapat pembayaran settlement.'
            );
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("
                ALTER TABLE payments
                DROP CONSTRAINT IF EXISTS payments_target_check
            ");
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['settlement_id', 'status']);
            $table->dropConstrainedForeignId('settlement_id');

            $table->foreignId('order_id')
                ->nullable()
                ->constrained('orders')
                ->restrictOnDelete();

            $table->index(['order_id', 'status']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("
                ALTER TABLE payments
                ADD CONSTRAINT payments_target_check
                CHECK (
                    (
                        booking_id IS NOT NULL
                        AND order_id IS NULL
                        AND purpose = 'booking_dp'
                    )
                    OR
                    (
                        booking_id IS NULL
                        AND order_id IS NOT NULL
                        AND purpose = 'order_payment'
                    )
                )
            ");
        }
    }
};
