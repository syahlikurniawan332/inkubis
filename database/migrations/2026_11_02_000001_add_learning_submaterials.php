<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_submaterials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_material_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order');
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::table('learning_lessons', function (Blueprint $table) {
            $table->foreignId('learning_submaterial_id')
                ->nullable()
                ->after('learning_material_id')
                ->constrained()
                ->nullOnDelete();
        });

        DB::transaction(function () {
            DB::table('learning_materials')->orderBy('id')->eachById(function ($material) {
                $hasLessons = DB::table('learning_lessons')
                    ->where('learning_material_id', $material->id)
                    ->exists();

                if (! $hasLessons) {
                    return;
                }

                $title = $material->title === 'Perizinan Industri'
                    ? 'Materi lama — periksa kembali'
                    : 'Pembahasan Utama';

                $submaterialId = DB::table('learning_submaterials')->insertGetId([
                    'learning_material_id' => $material->id,
                    'title' => $title,
                    'description' => $material->title === 'Perizinan Industri'
                        ? 'Video ini berasal dari susunan lama dan perlu diperiksa sebelum diterbitkan.'
                        : null,
                    'sort_order' => 1,
                    'is_published' => (bool) $material->is_published,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('learning_lessons')
                    ->where('learning_material_id', $material->id)
                    ->update(['learning_submaterial_id' => $submaterialId]);
            });
        });
    }

    public function down(): void
    {
        Schema::table('learning_lessons', function (Blueprint $table) {
            $table->dropConstrainedForeignId('learning_submaterial_id');
        });

        Schema::dropIfExists('learning_submaterials');
    }
};
