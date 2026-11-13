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

    public function staffMembers()
    {
        return $this->belongsToMany(User::class, 'inkubis_program_staff', 'inkubis_program_id', 'user_id')
            ->withTimestamps();
    }

    public function selectionCriteria()
    {
        return $this->hasMany(InkubisSelectionCriterion::class, 'inkubis_program_id')
            ->orderBy('sort_order')->orderBy('id');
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
}
