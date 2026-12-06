
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_audits', function (Blueprint $table) {
            $table->id();

            // Transaksi induk.
            $table->foreignId('purchase_id')
                ->constrained('purchases')
                ->restrictOnDelete();

            // Bahan spesifik yang sedang diaudit.
            $table->foreignId('purchase_item_id')
                ->constrained('purchase_items')
                ->restrictOnDelete();

            // Tahap pemeriksaan.
            // procurement, receiving
            $table->string('audit_stage', 20);

            // Versi audit per bahan dan tahap.
            $table->unsignedInteger('audit_version')->default(1);

            // Identitas model AI.
            $table->string('model_name', 100)
                ->default('purchase_audit');

            $table->string('model_version', 50)->nullable();

            // pending, completed, failed
            $table->string('status', 20)->default('pending');

            // NORMAL, INFO_LOG, WASPADA, KRITIS
            $table->string('status_peringatan', 20)->nullable();

            // Apakah Admin perlu menerima notifikasi?
            $table->boolean('kirim_notif_admin')->default(false);

            // Metadata tambahan.
            // low, medium, high, critical
            $table->string('risk_level', 20)->nullable();

            // approve, review, stop_buy
            $table->string('recommendation', 30)->nullable();

            // Skor anomali model, jika tersedia.
            $table->decimal('anomaly_score', 10, 6)->nullable();

            // Perbandingan harga per satuan dasar bahan.
            $table->decimal('baseline_unit_price', 14, 2)->nullable();

            $table->decimal('observed_unit_price', 14, 2)->nullable();

            // Selisih harga dalam rupiah.
            $table->decimal('price_difference_amount', 14, 2)
                ->nullable();

            // Persentase kenaikan harga.
            $table->decimal('price_deviation_percentage', 10, 2)
                ->nullable();

            // Persentase kekurangan penerimaan.
            $table->decimal('quantity_deviation_percentage', 10, 2)
                ->nullable();

            // Snapshot seluruh input yang dikirim ke FastAPI.
            $table->jsonb('input_snapshot')->nullable();

            // Respons asli FastAPI.
            $table->jsonb('model_output')->nullable();

            // Penjelasan dan aturan yang terpicu.
            $table->jsonb('findings')->nullable();

            // Waktu audit diselesaikan.
            $table->dateTimeTz('audited_at')->nullable();

            // Informasi error jika inferensi gagal.
            $table->text('error_message')->nullable();

            // Admin yang memeriksa hasil AI.
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // pending, accepted, rejected, overridden
            $table->string('review_status', 20)
                ->default('pending');

            $table->text('review_notes')->nullable();

            $table->timestamps();

            // Satu versi audit per bahan dan tahap.
            $table->unique(
                [
                    'purchase_item_id',
                    'audit_stage',
                    'audit_version',
                ],
                'purchase_audits_item_stage_version_unique'
            );

            // Index pencarian.
            $table->index(
                ['purchase_id', 'audit_stage', 'created_at'],
                'purchase_audits_purchase_stage_index'
            );

            $table->index(
                ['status', 'status_peringatan'],
                'purchase_audits_status_warning_index'
            );

            $table->index(
                ['kirim_notif_admin', 'created_at'],
                'purchase_audits_notification_index'
            );

            $table->index(
                ['review_status', 'created_at'],
                'purchase_audits_review_index'
            );
        });

        DB::statement("
            ALTER TABLE purchase_audits
            ADD CONSTRAINT purchase_audits_stage_valid
            CHECK (
                audit_stage IN (
                    'procurement',
                    'receiving'
                )
            )
        ");

        DB::statement("
            ALTER TABLE purchase_audits
            ADD CONSTRAINT purchase_audits_status_valid
            CHECK (
                status IN (
                    'pending',
                    'completed',
                    'failed'
                )
            )
        ");

        DB::statement("
            ALTER TABLE purchase_audits
            ADD CONSTRAINT purchase_audits_warning_valid
            CHECK (
                status_peringatan IS NULL
                OR status_peringatan IN (
                    'NORMAL',
                    'INFO_LOG',
                    'WASPADA',
                    'KRITIS'
                )
            )
        ");

        DB::statement("
            ALTER TABLE purchase_audits
            ADD CONSTRAINT purchase_audits_review_valid
            CHECK (
                review_status IN (
                    'pending',
                    'accepted',
                    'rejected',
                    'overridden'
                )
            )
        ");

        DB::statement("
            ALTER TABLE purchase_audits
            ADD CONSTRAINT purchase_audits_version_positive
            CHECK (audit_version > 0)
        ");

        DB::statement("
            ALTER TABLE purchase_audits
            ADD CONSTRAINT purchase_audits_notification_consistent
            CHECK (
                status_peringatan IS NOT NULL
                OR kirim_notif_admin = FALSE
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_audits');
    }
};
