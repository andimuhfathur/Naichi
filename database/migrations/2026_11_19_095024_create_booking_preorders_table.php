
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_preorders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('booking_id')
                ->unique()
                ->constrained('bookings')
                ->restrictOnDelete();

            // Diisi setelah pre-order dikonversi menjadi Order.
            $table->foreignId('order_id')
                ->nullable()
                ->unique()
                ->constrained('orders')
                ->restrictOnDelete();

            $table->timestampTz('converted_at')->nullable();

            $table->timestamps();
        });

        Schema::create('booking_preorder_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('booking_preorder_id')
                ->constrained('booking_preorders')
                ->cascadeOnDelete();

            $table->foreignId('menu_id')
                ->nullable()
                ->constrained('menus')
                ->nullOnDelete();

            // Snapshot menu saat customer melakukan booking.
            $table->string('menu_name_snapshot', 150);
            $table->decimal('unit_price_snapshot', 12, 2);

            $table->unsignedSmallInteger('quantity');
            $table->text('notes')->nullable();

            // Status dapur sudah bisa berubah sebelum check-in.
            $table->string('status', 20)->default('received');

            // Diisi setelah item dikonversi menjadi OrderItem.
            $table->foreignId('order_item_id')
                ->nullable()
                ->unique()
                ->constrained('order_items')
                ->restrictOnDelete();

            $table->timestamps();

            $table->index(['booking_preorder_id', 'status']);
        });

        Schema::create('booking_preorder_item_options', function (Blueprint $table) {
            $table->id();

            $table->foreignId('booking_preorder_item_id')
                ->constrained('booking_preorder_items')
                ->cascadeOnDelete();

            $table->foreignId('menu_option_id')
                ->nullable()
                ->constrained('menu_options')
                ->nullOnDelete();

            // Snapshot pilihan tambahan.
            $table->string('option_name_snapshot', 100);
            $table->decimal('additional_price_snapshot', 12, 2);
            $table->unsignedSmallInteger('quantity')->default(1);

            $table->timestamps();
        });

        DB::statement("
            ALTER TABLE booking_preorder_items
            ADD CONSTRAINT booking_preorder_items_quantity_check
            CHECK (quantity > 0)
        ");

        DB::statement("
            ALTER TABLE booking_preorder_items
            ADD CONSTRAINT booking_preorder_items_price_check
            CHECK (unit_price_snapshot >= 0)
        ");

        DB::statement("
            ALTER TABLE booking_preorder_items
            ADD CONSTRAINT booking_preorder_items_status_check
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
            ALTER TABLE booking_preorder_item_options
            ADD CONSTRAINT booking_preorder_item_options_quantity_check
            CHECK (quantity > 0)
        ");

        DB::statement("
            ALTER TABLE booking_preorder_item_options
            ADD CONSTRAINT booking_preorder_item_options_price_check
            CHECK (additional_price_snapshot >= 0)
        ");

        DB::statement("
            ALTER TABLE booking_preorders
            ADD CONSTRAINT booking_preorders_conversion_check
            CHECK (
                (order_id IS NULL AND converted_at IS NULL)
                OR
                (order_id IS NOT NULL AND converted_at IS NOT NULL)
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_preorder_item_options');
        Schema::dropIfExists('booking_preorder_items');
        Schema::dropIfExists('booking_preorders');
    }
};
