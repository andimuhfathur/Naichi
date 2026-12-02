
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE bookings
            ALTER COLUMN table_combination_id DROP NOT NULL
        ");
    }

    public function down(): void
    {
        if (DB::table('bookings')
            ->whereNull('table_combination_id')
            ->exists()
        ) {
            throw new RuntimeException(
                'Tidak dapat rollback: terdapat booking tanpa table_combination_id.'
            );
        }

        DB::statement("
            ALTER TABLE bookings
            ALTER COLUMN table_combination_id SET NOT NULL
        ");
    }
};
