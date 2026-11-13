<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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

        $defaults = [
            ['Kelayakan model bisnis', 'Model Bisnis', 'percentage', '%', 'increase', 20],
            ['Keunikan dan nilai tambah produk', 'Produk', 'percentage', '%', 'increase', 20],
            ['Potensi pasar dan strategi pemasaran', 'Pemasaran', 'percentage', '%', 'increase', 20],
            ['Kesiapan produksi dan operasional', 'Produksi', 'percentage', '%', 'increase', 15],
            ['Kapasitas dan kompetensi tim', 'SDM & Manajemen', 'percentage', '%', 'increase', 15],
            ['Komitmen dan kebutuhan inkubasi', 'Pendampingan', 'percentage', '%', 'increase', 10],
        ];
        $now = now();
        foreach (DB::table('inkubis_programs')->pluck('id') as $programId) {
            foreach ($defaults as $index => [$name, $category, $type, $unit, $direction, $weight]) {
                DB::table('inkubis_progress_indicators')->insert([
                    'inkubis_program_id' => $programId,
                    'name' => $name,
                    'description' => 'Indikator awal yang dapat disesuaikan ketika KPI resmi program ditetapkan.',
                    'category' => $category,
                    'input_type' => $type,
                    'unit' => $unit,
                    'direction' => $direction,
                    'weight' => $weight,
                    'sort_order' => $index + 1,
                    'active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inkubis_progress_evidences');
        Schema::dropIfExists('inkubis_progress_values');
        Schema::dropIfExists('inkubis_progress_reports');
        Schema::dropIfExists('inkubis_progress_indicators');
    }
};
