<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_assessment_settings', function (Blueprint $table) {
            $table->boolean('is_active')->default(false)->after('randomize_questions');
        });

        DB::table('learning_assessment_settings')
            ->where('status', 'published')
            ->update(['is_active' => true]);

        Schema::table('learning_assessment_settings', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }

    public function down(): void
    {
        Schema::table('learning_assessment_settings', function (Blueprint $table) {
            $table->string('status', 20)->default('draft');
        });

        DB::table('learning_assessment_settings')
            ->where('is_active', true)
            ->update(['status' => 'published']);

        Schema::table('learning_assessment_settings', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
