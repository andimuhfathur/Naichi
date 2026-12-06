
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();

            $table->string('purchase_code', 50)->unique();

            // Pemasok yang terdaftar.
            $table->foreignId('supplier_id')
                ->nullable()
                ->constrained('suppliers')
                ->restrictOnDelete();

            // Lokasi pembelian terdaftar.
            $table->foreignId('purchase_location_id')
                ->nullable()
                ->constrained('purchase_locations')
                ->restrictOnDelete();

            // Pegawai yang melakukan pembelian.
            $table->foreignId('purchased_by')
                ->constrained('users')
                ->restrictOnDelete();

            // Pegawai yang memverifikasi penerimaan.
            $table->foreignId('received_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            // Identitas pedagang saat transaksi.
            // Snapshot agar riwayat tidak berubah.
            $table->string('merchant_code', 30)->nullable();

            // Snapshot status pedagang ketika transaksi.
            $table->string('merchant_status', 20)
                ->default('normal');

            // Empat jalur pembelian AI.
            $table->string('purchase_channel', 30);

            // Waktu transaksi dengan timezone.
            $table->timestampTz('purchased_at');

            // Status transaksi.
            $table->string('status', 30)->default('draft');

            // Total nilai pembelian.
            $table->decimal('total_amount', 14, 2)->default(0);

            // Waktu penerimaan selesai diverifikasi.
            $table->timestampTz('received_at')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['status', 'purchased_at']);
            $table->index(['supplier_id', 'purchased_at']);
            $table->index(['purchase_channel', 'purchased_at']);
            $table->index(['merchant_code', 'purchased_at']);
        });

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

        DB::statement("
            ALTER TABLE purchases
            ADD CONSTRAINT purchases_merchant_status_valid
            CHECK (
                merchant_status IN (
                    'prioritas',
                    'normal',
                    'blacklist'
                )
            )
        ");

        DB::statement("
            ALTER TABLE purchases
            ADD CONSTRAINT purchases_total_amount_valid
            CHECK (total_amount >= 0)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
