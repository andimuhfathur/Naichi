<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('portion_prediction_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portion_prediction_id')->constrained('portion_predictions')->restrictOnDelete();
            $table->foreignId('ingredient_id')->constrained('ingredients')->restrictOnDelete();
            $table->json('ingredient_snapshot')->nullable();
            $table->decimal('predicted_usage_quantity', 14, 3)->default(0);
            $table->decimal('average_daily_usage_14', 14, 3)->default(0);
            $table->decimal('current_stock_quantity', 14, 3)->default(0);
            $table->decimal('incoming_purchase_quantity', 14, 3)->default(0);
            $table->decimal('waste_buffer_pct', 8, 3)->default(7.5);
            $table->decimal('waste_buffer_quantity', 14, 3)->default(0);
            $table->decimal('recommended_purchase_quantity', 14, 3)->default(0);
            $table->string('unit_name', 30);
            $table->string('status', 40)->default('AMAN');
            $table->json('input_snapshot')->nullable();
            $table->json('model_output')->nullable();
            $table->text('template_pesan_wa')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['portion_prediction_id', 'ingredient_id'], 'portion_prediction_ingredient_unique');
        });

        Schema::create('ai_operational_factors', function (Blueprint $table) {
            $table->id();
            $table->date('operational_date')->unique();
            $table->boolean('is_holiday')->default(false);
            $table->boolean('is_ramadhan')->default(false);
            $table->boolean('is_paceklik')->default(false);
            $table->unsignedTinyInteger('hujan_intensity')->default(0);
            $table->boolean('promo_aktif')->default(false);
            $table->unsignedInteger('capacity_max')->default(500);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('portion_prediction_items', function (Blueprint $table) {
            $table->foreignId('approved_by')->nullable()->after('actual_portions')->constrained('users')->nullOnDelete();
            $table->timestampTz('approved_at')->nullable()->after('approved_by');
            $table->foreignId('actual_recorded_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
            $table->timestampTz('actual_recorded_at')->nullable()->after('actual_recorded_by');
        });

        Schema::create('ai_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('type', 60);
            $table->string('severity', 20)->default('warning');
            $table->string('title', 180);
            $table->text('message');
            $table->string('related_type', 100)->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->json('data')->nullable();
            $table->timestampTz('read_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['read_at', 'created_at']);
            $table->index(['related_type', 'related_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_notifications');
        Schema::table('portion_prediction_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('actual_recorded_by');
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['approved_at', 'actual_recorded_at']);
        });
        Schema::dropIfExists('ai_operational_factors');
        Schema::dropIfExists('portion_prediction_ingredients');
    }
};
