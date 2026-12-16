<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InkubisTenant extends Model
{
    /** @use HasFactory<\Database\Factories\InkubisTenantFactory> */
    use HasFactory;

    public const BUSINESS_CLUSTERS = [
        'Makanan & Minuman',
        'Kimia',
        'Olahan Sawit',
        'Olahan Karet',
    ];

    protected function casts(): array
    {
        return [
            'social_media' => 'array',
            'product_photos' => 'array',
            'certifications' => 'array',
            'marketing_channels' => 'array',
            'incubation_needs' => 'array',
            'production_capacity_value' => 'decimal:2',
            'business_started_year' => 'integer',
            'employee_count' => 'integer',
        ];
    }

    // Kebalikan dari hasMany di Program
    public function inkubis()
    {
        return $this->belongsTo(InkubisProgram::class, 'inkubis_program_id');
    }

    public function stage()
    {
        return $this->belongsTo(InkubisStage::class, 'tahapan_inkubasi_id');
    }

    // Relasi ke User
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function sourceRegistration()
    {
        return $this->belongsTo(FormPendaftaran::class, 'source_registration_id');
    }

    public function accessibleDocuments()
    {
        // Relasi ke Model InkubisDocument
        return $this->belongsToMany(
            InkubisDocument::class,      // Model tujuan
            'inkubis_document_accesses',   // Nama tabel pivot
            'tenant_id',                 // FK di tabel pivot yang merujuk ke Tenant
            'inkubis_document_id'        // FK di tabel pivot yang merujuk ke Dokumen
        )->withTimestamps();
    }

    public function postIncubationReports()
    {
        return $this->hasMany(PostIncubationReport::class, 'inkubis_tenant_id');
    }

    public function stageTransitions()
    {
        return $this->hasMany(TenantStageTransition::class, 'inkubis_tenant_id');
    }

}
