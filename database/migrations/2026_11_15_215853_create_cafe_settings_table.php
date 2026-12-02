<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cafe_settings', function (Blueprint $table) {
            $table->id();

            // Pengaturan pajak
            $table->boolean('tax_enabled')->default(false);
            $table->decimal('tax_rate', 5, 2)->default(0);

            // Pengaturan service charge
            $table->boolean('service_charge_enabled')->default(false);
            $table->decimal('service_charge_rate', 5, 2)->default(0);

            // Admin yang terakhir mengubah pengaturan
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });

        DB::statement("
            ALTER TABLE cafe_settings
            ADD CONSTRAINT cafe_settings_tax_rate_check
            CHECK (tax_rate >= 0 AND tax_rate <= 100)
        ");

        DB::statement("
            ALTER TABLE cafe_settings
            ADD CONSTRAINT cafe_settings_service_charge_rate_check
            CHECK (
                service_charge_rate >= 0
                AND service_charge_rate <= 100
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('cafe_settings');
    }
};
