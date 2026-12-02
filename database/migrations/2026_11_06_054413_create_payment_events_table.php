<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('payment_id')
                ->constrained('payments')
                ->restrictOnDelete();

            $table->string('provider', 50);

            // ID unik event dari payment gateway
            $table->string('provider_event_id', 150);

            $table->string('event_type', 100);

            // Payload webhook dalam format JSON
            $table->jsonb('payload')->nullable();

            // Apakah tanda tangan webhook sudah diverifikasi?
            $table->boolean('signature_verified')->default(false);

            // NULL berarti event belum selesai diproses
            $table->timestampTz('processed_at')->nullable();

            $table->timestamps();

            $table->unique([
                'provider',
                'provider_event_id'
            ]);

            $table->index(['payment_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');
    }
};
