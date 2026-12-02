<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('kitchen_status_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_item_id')
                ->constrained('order_items')
                ->restrictOnDelete();

            // NULL jika perubahan dilakukan otomatis oleh sistem
            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('previous_status', 20)->nullable();
            $table->string('new_status', 20);

            $table->text('notes')->nullable();

            $table->timestampTz('changed_at');

            $table->timestamps();

            $table->index(['order_item_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_status_logs');
    }
};
