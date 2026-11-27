<?php

namespace App\Support;

use App\Models\InkubisProgram;
use App\Models\InkubisTenant;
use App\Models\User;
use Illuminate\Support\Str;

class DriveDirectory
{
    public static function structure(InkubisProgram $program): array
    {
        return collect(['01 Pendaftaran', '02 Materi Program', '03 Data Tenant', '04 Laporan Tenant', '05 Dokumen Internal'])
            ->map(fn ($folder) => $program->nama_program.'/'.$folder)->all();
    }

    public static function registration(InkubisProgram $program, User $user): string
    {
        return $program->nama_program.'/01 Pendaftaran/'.self::entity($user->id, $user->name);
    }

    public static function material(InkubisProgram $program): string
    {
        return $program->nama_program.'/02 Materi Program';
    }

    public static function tenantData(InkubisProgram $program, InkubisTenant $tenant): string
    {
        return $program->nama_program.'/03 Data Tenant/'.self::entity($tenant->id, $tenant->nama_tenant).'/Dokumen';
    }

    public static function tenantReport(InkubisProgram $program, InkubisTenant $tenant, \DateTimeInterface $period): string
    {
        return self::tenantReportRoot($program, $tenant).'/'.$period->format('Y/m');
    }

    public static function tenantReportRoot(InkubisProgram $program, InkubisTenant $tenant): string
    {
        return $program->nama_program.'/04 Laporan Tenant/'.self::entity($tenant->id, $tenant->nama_tenant);
    }

    public static function tenantEvaluation(InkubisProgram $program, InkubisTenant $tenant, int $evaluationId, string $section): string
    {
        return self::tenantReportRoot($program, $tenant).'/Evaluasi Formal/'.$evaluationId.'/'.Str::slug($section ?: 'umum');
    }

    public static function internal(InkubisProgram $program): string
    {
        return $program->nama_program.'/05 Dokumen Internal';
    }

    private static function entity(int $id, string $name): string
    {
        return $id.'-'.Str::slug($name ?: 'tanpa-nama');
    }
}
