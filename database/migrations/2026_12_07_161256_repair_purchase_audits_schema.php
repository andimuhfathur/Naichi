<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'purchase_item_id' => fn (Blueprint $table) =>
                $table->foreignId('purchase_item_id')->nullable(),

            'audit_stage' => fn (Blueprint $table) =>
                $table->string('audit_stage', 20)->nullable(),

            'status_peringatan' => fn (Blueprint $table) =>
                $table->string('status_peringatan', 20)->nullable(),

            'kirim_notif_admin' => fn (Blueprint $table) =>
                $table->boolean('kirim_notif_admin')->default(false),

            'price_difference_amount' => fn (Blueprint $table) =>
                $table->decimal('price_difference_amount', 14, 2)->nullable(),

            'error_message' => fn (Blueprint $table) =>
                $table->text('error_message')->nullable(),
        ];

        foreach ($columns as $column => $definition) {
            if (!Schema::hasColumn('purchase_audits', $column)) {
                Schema::table('purchase_audits', function (Blueprint $table) use ($definition) {
                    $definition($table);
                });
            }
        }

        // Tabel audit saat ini kosong. Kolom baru wajib diisi untuk audit baru.
        DB::statement("
            ALTER TABLE purchase_audits
            ALTER COLUMN purchase_item_id SET NOT NULL,
            ALTER COLUMN audit_stage SET NOT NULL
        ");

        // Foreign key bahan yang diaudit.
        DB::statement("
            ALTER TABLE purchase_audits
            ADD CONSTRAINT purchase_audits_purchase_item_id_foreign
            FOREIGN KEY (purchase_item_id)
            REFERENCES purchase_items(id)
            ON DELETE RESTRICT
        ");

        // Hapus unique constraint lama yang tidak sesuai desain.
        DB::statement("
            ALTER TABLE purchase_audits
            DROP CONSTRAINT IF EXISTS purchase_audits_purchase_version_unique
        ");

        // Unique versi audit per bahan dan tahap.
        DB::statement("
            ALTER TABLE purchase_audits
            ADD CONSTRAINT purchase_audits_item_stage_version_unique
            UNIQUE (purchase_item_id, audit_stage, audit_version)
        ");

        // CHECK constraints.
        $checks = [
            'purchase_audits_stage_valid' =>
                "CHECK (audit_stage IN ('procurement', 'receiving'))",

            'purchase_audits_status_valid' =>
                "CHECK (status IN ('pending', 'completed', 'failed'))",

            'purchase_audits_warning_valid' =>
                "CHECK (status_peringatan IS NULL OR status_peringatan IN ('NORMAL', 'INFO_LOG', 'WASPADA', 'KRITIS'))",

            'purchase_audits_review_valid' =>
                "CHECK (review_status IN ('pending', 'accepted', 'rejected', 'overridden'))",

            'purchase_audits_version_positive' =>
                "CHECK (audit_version > 0)",

            'purchase_audits_notification_consistent' =>
                "CHECK (status_peringatan IS NOT NULL OR kirim_notif_admin = FALSE)",
        ];

        foreach ($checks as $name => $definition) {
            DB::statement(
                "ALTER TABLE purchase_audits ADD CONSTRAINT {$name} {$definition}"
            );
        }

        // Indeks sesuai desain migration asli.
        DB::statement("
            CREATE INDEX purchase_audits_purchase_stage_index
            ON purchase_audits (purchase_id, audit_stage, created_at)
        ");

        DB::statement("
            CREATE INDEX purchase_audits_status_warning_index
            ON purchase_audits (status, status_peringatan)
        ");

        DB::statement("
            CREATE INDEX purchase_audits_notification_index
            ON purchase_audits (kirim_notif_admin, created_at)
        ");

        DB::statement("
            CREATE INDEX purchase_audits_review_index
            ON purchase_audits (review_status, created_at)
        ");
    }

    public function down(): void
    {
        DB::statement("
            DROP INDEX IF EXISTS purchase_audits_purchase_stage_index,
            DROP INDEX IF EXISTS purchase_audits_status_warning_index,
            DROP INDEX IF EXISTS purchase_audits_notification_index,
            DROP INDEX IF EXISTS purchase_audits_review_index
        ");

        DB::statement("
            ALTER TABLE purchase_audits
            DROP CONSTRAINT IF EXISTS purchase_audits_item_stage_version_unique,
            DROP CONSTRAINT IF EXISTS purchase_audits_stage_valid,
            DROP CONSTRAINT IF EXISTS purchase_audits_status_valid,
            DROP CONSTRAINT IF EXISTS purchase_audits_warning_valid,
            DROP CONSTRAINT IF EXISTS purchase_audits_review_valid,
            DROP CONSTRAINT IF EXISTS purchase_audits_version_positive,
            DROP CONSTRAINT IF EXISTS purchase_audits_notification_consistent,
            DROP CONSTRAINT IF EXISTS purchase_audits_purchase_item_id_foreign
        ");

        Schema::table('purchase_audits', function (Blueprint $table) {
            $table->dropColumn([
                'purchase_item_id',
                'audit_stage',
                'status_peringatan',
                'kirim_notif_admin',
                'price_difference_amount',
                'error_message',
            ]);
        });

        DB::statement("
            ALTER TABLE purchase_audits
            ADD CONSTRAINT purchase_audits_purchase_version_unique
            UNIQUE (purchase_id, audit_version)
        ");
    }
};

