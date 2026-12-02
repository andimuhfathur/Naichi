<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            // Pembayaran DP reservasi
            $table->foreignId('booking_id')
                ->nullable()
                ->constrained('bookings')
                ->restrictOnDelete();

            // Pembayaran pesanan
            $table->foreignId('order_id')
                ->nullable()
                ->constrained('orders')
                ->restrictOnDelete();

            $table->string('payment_code', 40)->unique();

            // Tujuan pembayaran
            $table->string('purpose', 30);

            $table->decimal('amount', 12, 2);

            // cash atau qris
            $table->string('method', 20);

            // pending, paid, failed, expired, refunded
            $table->string('status', 20)->default('pending');

            // Referensi dari payment gateway
            $table->string('provider', 50)->nullable();
            $table->string('provider_reference', 150)->nullable();

            $table->timestampTz('paid_at')->nullable();

            // Khusus pencatatan konfirmasi manual oleh kasir
            $table->foreignId('confirmed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestampTz('confirmed_at')->nullable();

            $table->timestamps();

            $table->index(['booking_id', 'status']);
            $table->index(['order_id', 'status']);
            $table->index(['purpose', 'status']);
        });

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

        DB::statement("
        ALTER TABLE payments
        ADD CONSTRAINT payments_amount_check
        CHECK (amount > 0)
    ");

        DB::statement("
        ALTER TABLE payments
        ADD CONSTRAINT payments_method_check
        CHECK (method IN ('cash', 'qris'))
    ");

        DB::statement("
        ALTER TABLE payments
        ADD CONSTRAINT payments_status_check
        CHECK (
            status IN (
                'pending',
                'paid',
                'failed',
                'expired',
                'refunded'
            )
        )
    ");

        DB::statement("
        ALTER TABLE payments
        ADD CONSTRAINT payments_paid_time_check
        CHECK (status <> 'paid' OR paid_at IS NOT NULL)
    ");

        DB::statement("
        CREATE UNIQUE INDEX payments_provider_reference_unique
        ON payments (provider, provider_reference)
        WHERE provider_reference IS NOT NULL
    ");
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
