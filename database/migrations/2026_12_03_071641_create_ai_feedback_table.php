
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_feedback', function (Blueprint $table) {
            $table->id();

            // Feedback audit pengadaan.
            $table->foreignId('purchase_audit_id')
                ->nullable()
                ->constrained('purchase_audits')
                ->restrictOnDelete();

            // Feedback prediksi.
            $table->foreignId('portion_prediction_item_id')
                ->nullable()
                ->constrained('portion_prediction_items')
                ->restrictOnDelete();

            // Admin yang memberikan feedback.
            $table->foreignId('submitted_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Identitas model.
            $table->string('model_name', 100)->nullable();

            $table->string('model_version', 50)->nullable();

            // wajar, janggal, confirmed, corrected,
            // false_positive, false_negative, other
            $table->string('feedback_type', 30);

            // Hasil yang dihasilkan AI.
            $table->jsonb('expected_data')->nullable();

            // Hasil aktual atau koreksi Admin.
            $table->jsonb('actual_data')->nullable();

            $table->text('comment')->nullable();

            $table->timestamps();

            $table->index(
                ['feedback_type', 'created_at'],
                'ai_feedback_type_time_index'
            );

            $table->index(
                ['submitted_by', 'created_at'],
                'ai_feedback_submitter_index'
            );
        });

        DB::statement("
            ALTER TABLE ai_feedback
            ADD CONSTRAINT ai_feedback_exactly_one_target
            CHECK (
                (
                    purchase_audit_id IS NOT NULL
                    AND portion_prediction_item_id IS NULL
                )
                OR
                (
                    purchase_audit_id IS NULL
                    AND portion_prediction_item_id IS NOT NULL
                )
            )
        ");

        DB::statement("
            ALTER TABLE ai_feedback
            ADD CONSTRAINT ai_feedback_type_valid
            CHECK (
                feedback_type IN (
                    'wajar',
                    'janggal',
                    'confirmed',
                    'corrected',
                    'false_positive',
                    'false_negative',
                    'other'
                )
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_feedback');
    }

    };
