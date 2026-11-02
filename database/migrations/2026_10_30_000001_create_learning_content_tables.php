<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_stages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('learning_classicals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_stage_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order');
            $table->timestamps();
        });

        Schema::create('learning_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_classical_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order');
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('learning_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_material_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('drive_url')->nullable();
            $table->unsignedInteger('sort_order');
            $table->timestamps();
        });

        DB::table('learning_stages')->insert([
            [
                'name' => 'Pra Inkubasi',
                'slug' => 'pra-inkubasi',
                'description' => 'Materi persiapan sebelum mengikuti program inkubasi bisnis.',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Inkubasi',
                'slug' => 'inkubasi',
                'description' => 'Materi pengelolaan dan pengembangan usaha selama masa inkubasi.',
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Pasca Inkubasi',
                'slug' => 'pasca-inkubasi',
                'description' => 'Materi pertumbuhan, pemantauan, dan jejaring setelah masa inkubasi.',
                'sort_order' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_lessons');
        Schema::dropIfExists('learning_materials');
        Schema::dropIfExists('learning_classicals');
        Schema::dropIfExists('learning_stages');
    }
};
