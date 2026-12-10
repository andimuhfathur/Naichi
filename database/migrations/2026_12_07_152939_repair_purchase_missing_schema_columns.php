<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Purchase channel
        if (!Schema::hasColumn('purchases', 'purchase_channel')) {

            // Jangan mengarang kategori untuk transaksi lama.
            if (DB::table('purchases')->exists()) {
                throw new RuntimeException(
                    'Purchases berisi data. Mapping purchase_channel diperlukan sebelum migration.'
                );
            }

            Schema::table('purchases', function (Blueprint $table) {
                $table->string('purchase_channel', 30);
            });
        }

        // Received quantity dalam satuan dasar
        if (!Schema::hasColumn('purchase_items', 'received_base_quantity')) {
            Schema::table('purchase_items', function (Blueprint $table) {
                $table->decimal('received_base_quantity', 14, 3)
                    ->nullable();
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("
                CREATE INDEX IF NOT EXISTS
                purchases_purchase_channel_purchased_at_index
                ON purchases (purchase_channel, purchased_at)
            ");

            $channelConstraint = DB::selectOne("
                SELECT 1 FROM pg_constraint
                WHERE conname = 'purchases_channel_valid'
                AND conrelid = 'purchases'::regclass
            ");

            if (!$channelConstraint) {
                DB::statement("
                    ALTER TABLE purchases
                    ADD CONSTRAINT purchases_channel_valid
                    CHECK (
                        purchase_channel IN (
                            'pasar_basah_subuh',
                            'toko_grosir_kering',
                            'pemasok_rutin',
                            'online'
                        )
                    )
                ");
            }

            $receivedConstraint = DB::selectOne("
                SELECT 1 FROM pg_constraint
                WHERE conname = 'purchase_items_received_base_valid'
                AND conrelid = 'purchase_items'::regclass
            ");

            if (!$receivedConstraint) {
                DB::statement("
                    ALTER TABLE purchase_items
                    ADD CONSTRAINT purchase_items_received_base_valid
                    CHECK (
                        received_base_quantity IS NULL
                        OR received_base_quantity >= 0
                    )
                ");
            }
        }
    }

    public function down(): void
    {
        // Tidak menghapus kolom produksi atau riwayat pembelian.
    }
};
