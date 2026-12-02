<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('table_session_id')
                ->constrained('table_sessions')
                ->restrictOnDelete();

            $table->string('order_code', 30)->unique();

            $table->string('order_type', 20)->default('dine_in');
            $table->string('status', 20)->default('received');

            // Ringkasan perhitungan transaksi
            $table->decimal('subtotal', 12, 2)->default(0);

            // Simpan tarif sebagai persentase, contoh 10.00 = 10%
            $table->decimal('tax_rate_snapshot', 5, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);

            $table->decimal('service_rate_snapshot', 5, 2)->default(0);
            $table->decimal('service_amount', 12, 2)->default(0);

            $table->decimal('total_amount', 12, 2)->default(0);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['table_session_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        DB::statement("
        ALTER TABLE orders
        ADD CONSTRAINT orders_amounts_check
        CHECK (
            subtotal >= 0
            AND tax_rate_snapshot >= 0
            AND service_rate_snapshot >= 0
            AND tax_amount >= 0
            AND service_amount >= 0
            AND total_amount >= 0
        )
    ");

        DB::statement("
        ALTER TABLE orders
        ADD CONSTRAINT orders_type_check
        CHECK (order_type IN ('dine_in'))
    ");

        DB::statement("
        ALTER TABLE orders
        ADD CONSTRAINT orders_status_check
        CHECK (
            status IN (
                'received',
                'preparing',
                'ready',
                'served',
                'completed',
                'cancelled'
            )
        )
    ");
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
