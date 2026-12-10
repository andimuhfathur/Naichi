<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_feedback', function (Blueprint $table) {
            if (!Schema::hasColumn('ai_feedback', 'model_name')) {
                $table->string('model_name', 100)->nullable();
            }

            if (!Schema::hasColumn('ai_feedback', 'model_version')) {
                $table->string('model_version', 50)->nullable();
            }

            $table->index(
                ['submitted_by', 'created_at'],
                'ai_feedback_submitter_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('ai_feedback', function (Blueprint $table) {
            $table->dropIndex('ai_feedback_submitter_index');

            $columns = [];

            if (Schema::hasColumn('ai_feedback', 'model_name')) {
                $columns[] = 'model_name';
            }

            if (Schema::hasColumn('ai_feedback', 'model_version')) {
                $columns[] = 'model_version';
            }

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};

