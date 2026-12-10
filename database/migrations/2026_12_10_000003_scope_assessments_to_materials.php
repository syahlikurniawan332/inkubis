<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_questions', function (Blueprint $table) {
            $table->index(['learning_question_bank_id', 'is_active'], 'questions_bank_active_idx');
        });
        Schema::table('learning_questions', function (Blueprint $table) {
            $table->dropIndex('questions_bank_active_usage_idx');
            $table->dropColumn('usage');
        });

        Schema::table('learning_assessment_settings', function (Blueprint $table) {
            $table->index('learning_classical_id', 'assessment_settings_classical_idx');
            $table->dropUnique('learning_assessment_settings_learning_classical_id_unique');
            $table->foreignId('learning_material_id')
                ->nullable()
                ->after('learning_classical_id')
                ->unique('assessment_settings_material_unique')
                ->constrained()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('learning_assessment_settings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('learning_material_id');
            $table->dropIndex('assessment_settings_classical_idx');
            $table->unique('learning_classical_id');
        });

        Schema::table('learning_questions', function (Blueprint $table) {
            $table->string('usage', 12)->default('both')->after('explanation');
            $table->index(['learning_question_bank_id', 'is_active', 'usage'], 'questions_bank_active_usage_idx');
        });
        Schema::table('learning_questions', function (Blueprint $table) {
            $table->dropIndex('questions_bank_active_idx');
        });
    }
};
