<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inkubis_tenants', function (Blueprint $table) {
            $table->foreignId('tahapan_inkubasi_id')
                ->nullable()
                ->after('inkubis_program_id')
                ->constrained('inkubis_stages')
                ->nullOnDelete();
        });

        $incubationStageId = DB::table('inkubis_stages')
            ->where('tahapan_inkubasi', 'Masa-Inkubasi')
            ->value('id');
        $postIncubationStageId = DB::table('inkubis_stages')
            ->where('tahapan_inkubasi', 'Pasca-Inkubasi')
            ->value('id');

        if (! $incubationStageId) {
            return;
        }

        DB::table('inkubis_tenants')
            ->select(['id', 'inkubis_program_id'])
            ->orderBy('id')
            ->chunkById(100, function ($tenants) use ($incubationStageId, $postIncubationStageId) {
                $programStages = DB::table('inkubis_programs')
                    ->join('inkubis_stages', 'inkubis_stages.id', '=', 'inkubis_programs.tahapan_inkubasi_id')
                    ->whereIn('inkubis_programs.id', $tenants->pluck('inkubis_program_id'))
                    ->pluck('inkubis_stages.tahapan_inkubasi', 'inkubis_programs.id');

                foreach ($tenants as $tenant) {
                    $stageId = $programStages->get($tenant->inkubis_program_id) === 'Pasca-Inkubasi' && $postIncubationStageId
                        ? $postIncubationStageId
                        : $incubationStageId;
                    DB::table('inkubis_tenants')->where('id', $tenant->id)->update([
                        'tahapan_inkubasi_id' => $stageId,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('inkubis_tenants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tahapan_inkubasi_id');
        });
    }
};
