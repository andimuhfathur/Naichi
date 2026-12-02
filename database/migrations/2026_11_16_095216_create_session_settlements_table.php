
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_settlements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('table_session_id')
                ->constrained('table_sessions')
                ->restrictOnDelete();

            $table->string('settlement_code', 40)->unique();

            // Snapshot perhitungan tagihan
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_rate_snapshot', 5, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('service_rate_snapshot', 5, 2)->default(0);
            $table->decimal('service_amount', 12, 2)->default(0);

            $table->decimal('gross_amount', 12, 2)->default(0);
            $table->decimal('booking_dp_credit', 12, 2)->default(0);
            $table->decimal('amount_due', 12, 2)->default(0);

            $table->string('status', 20)->default('pending');

            $table->timestampTz('requested_at')->useCurrent();
            $table->timestampTz('paid_at')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['table_session_id', 'status']);
        });

        DB::statement("
            ALTER TABLE session_settlements
            ADD CONSTRAINT session_settlements_status_check
            CHECK (status IN ('pending', 'paid', 'cancelled'))
        ");

        DB::statement("
            ALTER TABLE session_settlements
            ADD CONSTRAINT session_settlements_amounts_check
            CHECK (
                subtotal >= 0
                AND tax_rate_snapshot >= 0
                AND service_rate_snapshot >= 0
                AND tax_amount >= 0
                AND service_amount >= 0
                AND gross_amount >= 0
                AND booking_dp_credit >= 0
                AND amount_due >= 0
            )
        ");

        DB::statement("
            ALTER TABLE session_settlements
            ADD CONSTRAINT session_settlements_paid_at_check
            CHECK (status <> 'paid' OR paid_at IS NOT NULL)
        ");

        // Hanya satu settlement aktif untuk setiap sesi.
        // Settlement cancelled boleh digantikan settlement baru.
        DB::statement("
            CREATE UNIQUE INDEX session_settlements_one_active_per_session
            ON session_settlements (table_session_id)
            WHERE status <> 'cancelled'
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('session_settlements');
    }
};
