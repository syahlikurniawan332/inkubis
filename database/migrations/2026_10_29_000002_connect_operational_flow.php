<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_pendaftarans', function (Blueprint $table) {
            $table->foreignId('jadwal_pendaftaran_id')->nullable()->constrained('jadwal_pendaftaran')->nullOnDelete();
            $table->string('status', 30)->default('in_review');
            $table->string('current_stage', 30)->default('documents');
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->unique(['user_id', 'jadwal_pendaftaran_id'], 'registration_user_schedule_unique');
        });
        Schema::table('inkubis_tenants', function (Blueprint $table) {
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->json('social_media')->nullable();
            $table->string('logo_path')->nullable();
            $table->json('product_photos')->nullable();
        });
        Schema::table('inkubis_documents', function (Blueprint $table) {
            $table->timestamp('validated_at')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('original_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('inkubis_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('validated_by');
            $table->dropColumn(['validated_at', 'original_name']);
        });
        Schema::table('inkubis_tenants', function (Blueprint $table) {
            $table->dropColumn(['phone', 'email', 'address', 'social_media', 'logo_path', 'product_photos']);
        });
        Schema::table('form_pendaftarans', function (Blueprint $table) {
            $table->dropUnique('registration_user_schedule_unique');
            $table->dropConstrainedForeignId('jadwal_pendaftaran_id');
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['status', 'current_stage', 'rejection_reason', 'reviewed_at', 'submitted_at', 'accepted_at']);
        });
    }
};
