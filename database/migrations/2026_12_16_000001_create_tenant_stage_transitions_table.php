<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_stage_transitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inkubis_tenant_id')->constrained('inkubis_tenants')->cascadeOnDelete();
            $table->foreignId('from_stage_id')->constrained('inkubis_stages')->restrictOnDelete();
            $table->foreignId('to_stage_id')->constrained('inkubis_stages')->restrictOnDelete();
            $table->date('effective_on');
            $table->string('status', 20)->default('scheduled');
            $table->text('notes')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at');
            $table->timestamp('applied_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'effective_on']);
            $table->index(['inkubis_tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_stage_transitions');
    }
};
