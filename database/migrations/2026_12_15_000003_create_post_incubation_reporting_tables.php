<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_incubation_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inkubis_program_id')->constrained('inkubis_programs')->cascadeOnDelete();
            $table->string('name', 120);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->date('due_on');
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['inkubis_program_id', 'name'], 'post_period_program_name_unique');
            $table->index(['inkubis_program_id', 'is_active', 'starts_on'], 'post_period_program_active_start');
        });

        Schema::create('post_incubation_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_incubation_period_id')->constrained('post_incubation_periods')->cascadeOnDelete();
            $table->foreignId('inkubis_tenant_id')->constrained('inkubis_tenants')->cascadeOnDelete();
            $table->string('status', 30)->default('draft');
            $table->decimal('revenue_amount', 18, 2)->nullable();
            $table->decimal('production_quantity', 18, 2)->nullable();
            $table->string('production_unit', 60)->nullable();
            $table->decimal('sold_quantity', 18, 2)->nullable();
            $table->unsignedInteger('employee_count')->nullable();
            $table->text('achievements')->nullable();
            $table->text('obstacles')->nullable();
            $table->text('assistance_needs')->nullable();
            $table->text('additional_notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();

            $table->unique(['post_incubation_period_id', 'inkubis_tenant_id'], 'post_report_period_tenant_unique');
            $table->index(['status', 'submitted_at'], 'post_report_status_submitted');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_incubation_reports');
        Schema::dropIfExists('post_incubation_periods');
    }
};
