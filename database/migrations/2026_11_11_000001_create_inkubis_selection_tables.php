<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inkubis_selection_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inkubis_program_id')->constrained('inkubis_programs')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('weight', 5, 2);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['inkubis_program_id', 'active', 'sort_order'], 'selection_criteria_program_active_order');
        });

        Schema::create('inkubis_registration_assessors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_pendaftaran_id')->constrained('form_pendaftarans')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['form_pendaftaran_id', 'user_id'], 'registration_assessor_unique');
        });

        Schema::create('inkubis_registration_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_pendaftaran_id')->constrained('form_pendaftarans')->cascadeOnDelete();
            $table->foreignId('assessor_id')->constrained('users')->cascadeOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->unique(['form_pendaftaran_id', 'assessor_id'], 'registration_assessment_unique');
        });

        Schema::create('inkubis_registration_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('inkubis_registration_assessments')->cascadeOnDelete();
            $table->foreignId('criterion_id')->constrained('inkubis_selection_criteria')->cascadeOnDelete();
            $table->decimal('score', 5, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['assessment_id', 'criterion_id'], 'assessment_criterion_score_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inkubis_registration_scores');
        Schema::dropIfExists('inkubis_registration_assessments');
        Schema::dropIfExists('inkubis_registration_assessors');
        Schema::dropIfExists('inkubis_selection_criteria');
    }
};
