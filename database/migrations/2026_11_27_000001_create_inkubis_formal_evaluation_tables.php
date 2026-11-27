<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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

    public function down(): void
    {
        Schema::dropIfExists('inkubis_formal_evaluation_evidences');
        Schema::dropIfExists('inkubis_formal_evaluations');
    }
};
