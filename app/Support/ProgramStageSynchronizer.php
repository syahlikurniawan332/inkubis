<?php

namespace App\Support;

use App\Models\FormPendaftaran;
use App\Models\InkubisProgram;
use App\Models\InkubisStage;
use App\Models\JadwalPendaftaran;
use Illuminate\Support\Facades\DB;

class ProgramStageSynchronizer
{
    public static function synchronize(): int
    {
        return DB::transaction(function (): int {
            JadwalPendaftaran::query()
                ->where('status', 'buka')
                ->where('tanggal_tutup', '<=', now())
                ->update(['status' => 'tutup']);

            $stageIds = InkubisStage::query()
                ->whereIn('tahapan_inkubasi', [
                    InkubisProgram::STAGE_PRE_ENTREPRENEURSHIP,
                    InkubisProgram::STAGE_PRE_INCUBATION,
                    InkubisProgram::STAGE_INCUBATION,
                ])
                ->pluck('id', 'tahapan_inkubasi');

            $preEntrepreneurshipStageId = $stageIds->get(InkubisProgram::STAGE_PRE_ENTREPRENEURSHIP);
            $preIncubationStageId = $stageIds->get(InkubisProgram::STAGE_PRE_INCUBATION);
            $incubationStageId = $stageIds->get(InkubisProgram::STAGE_INCUBATION);
            if (! $preEntrepreneurshipStageId || ! $preIncubationStageId) {
                return 0;
            }

            // Jadwal baru yang belum berakhir menandai program kembali dalam fase
            // penerimaan peserta. Riwayat jadwal lama tidak boleh menimpanya.
            $registrationProgramIds = JadwalPendaftaran::query()
                ->where('status', 'buka')
                ->where('tanggal_tutup', '>', now())
                ->distinct()
                ->pluck('inkubis_program_id');

            $reopened = InkubisProgram::query()
                ->whereIn('id', $registrationProgramIds)
                ->whereHas('stage', fn ($query) => $query->whereIn(
                    'tahapan_inkubasi',
                    InkubisProgram::REGISTRATION_SCHEDULE_STAGES
                ))
                ->update([
                    'tahapan_inkubasi_id' => $preEntrepreneurshipStageId,
                    'pra_kewirausahaan' => true,
                ]);

            $completedProgramIds = JadwalPendaftaran::query()
                ->where(function ($query) {
                    $query->where('status', 'tutup')
                        ->orWhere('tanggal_tutup', '<=', now());
                })
                ->whereNotIn('inkubis_program_id', $registrationProgramIds)
                ->distinct()
                ->pluck('inkubis_program_id');

            $completed = InkubisProgram::query()
                ->whereIn('id', $completedProgramIds)
                ->where('tahapan_inkubasi_id', $preEntrepreneurshipStageId)
                ->update([
                    'tahapan_inkubasi_id' => $preIncubationStageId,
                    'pra_kewirausahaan' => false,
                ]);

            $incubating = 0;
            if ($incubationStageId) {
                $acceptedProgramIds = FormPendaftaran::query()
                    ->whereIn('inkubis_program_id', $completedProgramIds)
                    ->where('status', 'accepted')
                    ->distinct()
                    ->pluck('inkubis_program_id');
                $unresolvedProgramIds = FormPendaftaran::query()
                    ->whereIn('inkubis_program_id', $completedProgramIds)
                    ->whereNotIn('status', ['accepted', 'rejected'])
                    ->distinct()
                    ->pluck('inkubis_program_id');
                $readyForIncubationIds = $acceptedProgramIds->diff($unresolvedProgramIds);

                $incubating = InkubisProgram::query()
                    ->whereIn('id', $readyForIncubationIds)
                    ->whereIn('tahapan_inkubasi_id', [
                        $preEntrepreneurshipStageId,
                        $preIncubationStageId,
                    ])
                    ->update([
                        'tahapan_inkubasi_id' => $incubationStageId,
                        'pra_kewirausahaan' => false,
                    ]);
            }

            return $reopened + $completed + $incubating;
        });
    }
}
