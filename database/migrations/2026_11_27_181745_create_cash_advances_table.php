
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_advances', function (Blueprint $table) {
            $table->id();

            // Identitas karyawan, bukan relasi ke users.
            $table->string('username', 100);

            $table->decimal('amount', 12, 2);
            $table->text('description')->nullable();

            $table->string('status', 20)->default('pending');

            // Admin yang membuat kasbon.
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            // Admin yang melunasi kasbon.
            $table->foreignId('settled_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestampTz('settled_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('username');
        });

        DB::statement("
            ALTER TABLE cash_advances
            ADD CONSTRAINT cash_advances_amount_check
            CHECK (amount > 0)
        ");

        DB::statement("
            ALTER TABLE cash_advances
            ADD CONSTRAINT cash_advances_status_check
            CHECK (status IN ('pending', 'settled'))
        ");

        DB::statement("
            ALTER TABLE cash_advances
            ADD CONSTRAINT cash_advances_settlement_check
            CHECK (
                (
                    status = 'pending'
                    AND settled_by IS NULL
                    AND settled_at IS NULL
                )
                OR
                (
                    status = 'settled'
                    AND settled_by IS NOT NULL
                    AND settled_at IS NOT NULL
                )
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_advances');
    }
};
