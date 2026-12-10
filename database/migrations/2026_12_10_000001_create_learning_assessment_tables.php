<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_question_banks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_classical_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learning_material_id')->constrained()->cascadeOnDelete();
            $table->string('name', 180);
            $table->text('description')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->index(['learning_classical_id', 'status']);
        });

        Schema::create('learning_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_question_bank_id')->constrained()->cascadeOnDelete();
            $table->text('prompt');
            $table->text('option_a');
            $table->text('option_b');
            $table->text('option_c');
            $table->text('option_d');
            $table->char('correct_option', 1);
            $table->text('explanation')->nullable();
            $table->string('usage', 12)->default('both');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();
            $table->index(['learning_question_bank_id', 'is_active', 'usage'], 'questions_bank_active_usage_idx');
        });

        Schema::create('learning_assessment_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_classical_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('pre_question_count')->default(10);
            $table->unsignedSmallInteger('post_question_count')->default(10);
            $table->unsignedSmallInteger('duration_minutes')->default(30);
            $table->unsignedSmallInteger('max_attempts')->default(3);
            $table->unsignedTinyInteger('passing_score')->default(70);
            $table->boolean('randomize_questions')->default(true);
            $table->string('status', 20)->default('draft');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_assessment_settings');
        Schema::dropIfExists('learning_questions');
        Schema::dropIfExists('learning_question_banks');
    }
};
