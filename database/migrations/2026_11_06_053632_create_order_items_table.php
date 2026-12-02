<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete();

            // Nullable agar riwayat tetap tersimpan
            // jika menu dihapus dari katalog
            $table->foreignId('menu_id')
                ->nullable()
                ->constrained('menus')
                ->nullOnDelete();

            // Snapshot informasi menu saat dipesan
            $table->string('menu_name_snapshot', 150);
            $table->decimal('unit_price_snapshot', 12, 2);

            $table->integer('quantity');

            $table->text('notes')->nullable();

            $table->string('status', 20)->default('received');

            $table->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestampTz('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();

            $table->timestamps();

            $table->index(['order_id', 'status']);
            $table->index('menu_id');
        });

        DB::statement("
        ALTER TABLE order_items
        ADD CONSTRAINT order_items_quantity_check
        CHECK (quantity > 0)
    ");

        DB::statement("
        ALTER TABLE order_items
        ADD CONSTRAINT order_items_price_check
        CHECK (unit_price_snapshot >= 0)
    ");

        DB::statement("
        ALTER TABLE order_items
        ADD CONSTRAINT order_items_status_check
        CHECK (
            status IN (
                'received',
                'preparing',
                'ready',
                'served',
                'cancelled'
            )
        )
    ");

        DB::statement("
        ALTER TABLE order_items
        ADD CONSTRAINT order_items_cancel_check
        CHECK (
            status <> 'cancelled'
            OR cancelled_at IS NOT NULL
        )
    ");
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
