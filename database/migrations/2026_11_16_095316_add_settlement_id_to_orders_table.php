
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('settlement_id')
                ->nullable()
                ->after('table_session_id')
                ->constrained('session_settlements')
                ->restrictOnDelete();

            $table->index(['settlement_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['settlement_id', 'status']);
            $table->dropConstrainedForeignId('settlement_id');
        });
    }
};
