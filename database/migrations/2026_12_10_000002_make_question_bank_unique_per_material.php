<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_question_banks', function (Blueprint $table) {
            $table->unique('learning_material_id', 'question_banks_material_unique');
        });
    }

    public function down(): void
    {
        Schema::table('learning_question_banks', function (Blueprint $table) {
            $table->dropUnique('question_banks_material_unique');
        });
    }
};
