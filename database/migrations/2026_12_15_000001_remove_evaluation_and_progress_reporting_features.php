<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('inkubis_formal_evaluation_evidences');
        Schema::dropIfExists('inkubis_formal_evaluations');
        Schema::dropIfExists('inkubis_progress_evidences');
        Schema::dropIfExists('inkubis_progress_values');
        Schema::dropIfExists('inkubis_progress_reports');
        Schema::dropIfExists('inkubis_progress_indicators');
    }

    public function down(): void
    {
        if (! Schema::hasTable('inkubis_progress_indicators')) {
            Schema::create('inkubis_progress_indicators', function (Blueprint $table) {
                $table->id();
                $table->foreignId('inkubis_program_id')->constrained('inkubis_programs')->cascadeOnDelete();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('category', 80)->default('Umum');
                $table->enum('input_type', ['number', 'currency', 'percentage', 'boolean'])->default('number');
                $table->string('unit', 40)->nullable();
                $table->enum('direction', ['increase', 'decrease', 'completion'])->default('increase');
                $table->decimal('weight', 5, 2)->default(0);
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('active')->default(true);
                $table->timestamps();

                $table->unique(['inkubis_program_id', 'name'], 'progress_indicator_program_name_unique');
                $table->index(['inkubis_program_id', 'active', 'sort_order'], 'progress_indicator_program_active_order');
            });
        }

        if (! Schema::hasTable('inkubis_progress_reports')) {
            Schema::create('inkubis_progress_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('inkubis_program_id')->constrained('inkubis_programs')->cascadeOnDelete();
                $table->foreignId('inkubis_tenant_id')->constrained('inkubis_tenants')->cascadeOnDelete();
                $table->enum('period_type', ['weekly', 'monthly'])->default('monthly');
                $table->date('period_start');
                $table->date('period_end');
                $table->enum('status', ['draft', 'submitted', 'revision', 'validated'])->default('draft');
                $table->text('achievement_summary')->nullable();
                $table->text('obstacles')->nullable();
                $table->text('next_plan')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('validated_at')->nullable();
                $table->text('validation_notes')->nullable();
                $table->timestamps();

                $table->unique(['inkubis_tenant_id', 'period_type', 'period_start'], 'progress_report_tenant_period_unique');
                $table->index(['inkubis_program_id', 'status', 'period_start'], 'progress_report_program_status_period');
            });
        }

        if (! Schema::hasTable('inkubis_progress_values')) {
            Schema::create('inkubis_progress_values', function (Blueprint $table) {
                $table->id();
                $table->foreignId('inkubis_progress_report_id')->constrained('inkubis_progress_reports')->cascadeOnDelete();
                $table->foreignId('inkubis_progress_indicator_id')->nullable()->constrained('inkubis_progress_indicators')->nullOnDelete();
                $table->string('indicator_name');
                $table->string('category', 80)->default('Umum');
                $table->enum('input_type', ['number', 'currency', 'percentage', 'boolean'])->default('number');
                $table->string('unit', 40)->nullable();
                $table->enum('direction', ['increase', 'decrease', 'completion'])->default('increase');
                $table->decimal('weight', 5, 2)->default(0);
                $table->decimal('target_value', 18, 2)->nullable();
                $table->decimal('actual_value', 18, 2)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['inkubis_progress_report_id', 'inkubis_progress_indicator_id'], 'progress_value_report_indicator_unique');
            });
        }

        if (! Schema::hasTable('inkubis_progress_evidences')) {
            Schema::create('inkubis_progress_evidences', function (Blueprint $table) {
                $table->id();
                $table->foreignId('inkubis_progress_report_id')->constrained('inkubis_progress_reports')->cascadeOnDelete();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('path');
                $table->string('original_name');
                $table->string('mime_type', 120);
                $table->unsignedBigInteger('file_size');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('inkubis_formal_evaluations')) {
            Schema::create('inkubis_formal_evaluations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('inkubis_program_id')->constrained('inkubis_programs')->cascadeOnDelete();
                $table->foreignId('inkubis_tenant_id')->constrained('inkubis_tenants')->cascadeOnDelete();
                $table->string('template_key', 50);
                $table->string('phase', 80);
                $table->date('baseline_start')->nullable();
                $table->date('baseline_end')->nullable();
                $table->date('evaluation_start')->nullable();
                $table->date('evaluation_end')->nullable();
                $table->enum('status', ['draft', 'submitted', 'revision', 'finalized'])->default('draft');
                $table->json('answers')->nullable();
                $table->text('main_findings')->nullable();
                $table->text('obstacles')->nullable();
                $table->text('follow_up')->nullable();
                $table->text('conclusion')->nullable();
                $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('submitted_at')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_notes')->nullable();
                $table->timestamp('finalized_at')->nullable();
                $table->timestamps();

                $table->index(['inkubis_program_id', 'status', 'evaluation_start'], 'formal_evaluation_program_status_period');
                $table->index(['inkubis_tenant_id', 'template_key', 'evaluation_start'], 'formal_evaluation_tenant_template_period');
            });
        }

        if (! Schema::hasTable('inkubis_formal_evaluation_evidences')) {
            Schema::create('inkubis_formal_evaluation_evidences', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('inkubis_formal_evaluation_id');
                $table->string('section_key', 80);
                $table->string('label')->nullable();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('path');
                $table->string('original_name');
                $table->string('mime_type', 120);
                $table->unsignedBigInteger('file_size');
                $table->timestamps();

                $table->index(['inkubis_formal_evaluation_id', 'section_key'], 'formal_evaluation_evidence_section');
                $table->foreign('inkubis_formal_evaluation_id', 'formal_evidence_evaluation_fk')
                    ->references('id')->on('inkubis_formal_evaluations')->cascadeOnDelete();
            });
        }
    }
};
