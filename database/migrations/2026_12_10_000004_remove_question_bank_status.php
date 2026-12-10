<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_question_banks', function (Blueprint $table) {
            $table->index('learning_classical_id', 'question_banks_classical_idx');
        });
        Schema::table('learning_question_banks', function (Blueprint $table) {
            $table->dropIndex('learning_question_banks_learning_classical_id_status_index');
            $table->dropColumn('status');
        });
    }

    public function down(): void
    {
        Schema::table('learning_question_banks', function (Blueprint $table) {
            $table->string('status', 20)->default('draft');
            $table->index(['learning_classical_id', 'status']);
        });
        Schema::table('learning_question_banks', function (Blueprint $table) {
            $table->dropIndex('question_banks_classical_idx');
        });
    }
};
