<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inkubis_registration_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_pendaftaran_id')->constrained('form_pendaftarans')->cascadeOnDelete();
            $table->string('stage', 30);
            $table->string('status', 30)->default('pending');
            $table->timestamp('scheduled_at')->nullable();
            $table->string('location')->nullable();
            $table->text('public_notes')->nullable();
            $table->text('internal_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['form_pendaftaran_id', 'stage'], 'registration_stage_unique');
            $table->index(['stage', 'status'], 'registration_stage_status_index');
        });

        Schema::create('inkubis_registration_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_pendaftaran_id')->constrained('form_pendaftarans')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 50);
            $table->string('stage', 30)->nullable();
            $table->string('status', 30)->nullable();
            $table->text('description');
            $table->timestamps();
            $table->index(['form_pendaftaran_id', 'created_at'], 'registration_history_timeline_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inkubis_registration_histories');
        Schema::dropIfExists('inkubis_registration_stages');
    }
};
