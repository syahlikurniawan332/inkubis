<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inkubis_mentoring_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inkubis_program_id')->constrained('inkubis_programs')->cascadeOnDelete();
            $table->foreignId('inkubis_tenant_id')->constrained('inkubis_tenants')->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('users')->cascadeOnDelete();
            $table->date('activity_date');
            $table->string('topic');
            $table->text('notes');
            $table->date('follow_up_date')->nullable();
            $table->enum('status', ['planned', 'completed'])->default('completed');
            $table->timestamps();

            $table->index(['inkubis_program_id', 'inkubis_tenant_id'], 'mentoring_program_tenant_idx');
            $table->index(['staff_id', 'activity_date'], 'mentoring_staff_activity_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inkubis_mentoring_notes');
    }
};
