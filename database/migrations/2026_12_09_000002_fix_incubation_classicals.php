<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $stageId = DB::table('learning_stages')->where('slug', 'inkubasi')->value('id');
        if (! $stageId) {
            return;
        }

        foreach ([1, 2, 3] as $sortOrder) {
            $existingId = DB::table('learning_classicals')
                ->where('learning_stage_id', $stageId)
                ->where('sort_order', $sortOrder)
                ->value('id');

            if ($existingId) {
                DB::table('learning_classicals')->where('id', $existingId)->update([
                    'name' => 'Klasikal '.$sortOrder,
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('learning_classicals')->insert([
                    'learning_stage_id' => $stageId,
                    'name' => 'Klasikal '.$sortOrder,
                    'description' => null,
                    'sort_order' => $sortOrder,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Struktur klasikal tetap dipertahankan agar materi yang sudah terhubung tidak ikut terhapus.
    }
};
