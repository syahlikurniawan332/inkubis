<?php

namespace App\Models;

use App\Models\FormPendaftaran;
use App\Models\InkubisDocument;
use App\Models\InkubisStage;
use App\Models\InkubisTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InkubisProgram extends Model
{
    /** @use HasFactory<\Database\Factories\InkubisProgramFactory> */
    use HasFactory;

    public const STAGE_PRE_ENTREPRENEURSHIP = 'Pra-Kewirausahaan';

    public const STAGE_PRE_INCUBATION = 'Pra-Inkubasi';

    public const STAGE_INCUBATION = 'Masa-Inkubasi';

    public const STAGE_POST_INCUBATION = 'Pasca-Inkubasi';

    public const REGISTRATION_STAGES = [self::STAGE_PRE_ENTREPRENEURSHIP];

    public const REGISTRATION_SCHEDULE_STAGES = [
        self::STAGE_PRE_ENTREPRENEURSHIP,
        self::STAGE_PRE_INCUBATION,
    ];

    public function acceptsRegistration(): bool
    {
        return in_array($this->stage?->tahapan_inkubasi, self::REGISTRATION_STAGES, true);
    }

    public function canScheduleRegistration(): bool
    {
        return in_array($this->stage?->tahapan_inkubasi, self::REGISTRATION_SCHEDULE_STAGES, true);
    }

    // Satu program memiliki banyak tenant
    public function tenants()
    {
        return $this->hasMany(InkubisTenant::class);
    }

    // Satu program memiliki banyak dokumen
    public function documents()
    {
        return $this->hasMany(InkubisDocument::class);
    }

    // Satu program memiliki banyak form pendaftaran
    public function registrationForms()
    {
        return $this->hasMany(FormPendaftaran::class);
    }

    // program ini sedang di tahap apa
    public function stage()
    {
        return $this->belongsTo(InkubisStage::class, 'tahapan_inkubasi_id');
    }

    public function progressIndicators()
    {
        return $this->hasMany(InkubisProgressIndicator::class, 'inkubis_program_id')
            ->orderBy('sort_order')->orderBy('id');
    }

    public function progressReports()
    {
        return $this->hasMany(InkubisProgressReport::class, 'inkubis_program_id');
    }

    public function formalEvaluations()
    {
        return $this->hasMany(InkubisFormalEvaluation::class, 'inkubis_program_id');
    }
}
