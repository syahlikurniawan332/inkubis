<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FormPendaftaran extends Model
{
    /** @use HasFactory<\Database\Factories\FormPendaftaranFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function schedule()
    {
        return $this->belongsTo(JadwalPendaftaran::class, 'jadwal_pendaftaran_id');
    }

    // relasi ke user yang mengisi form pendaftaran
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // relasi ke program inkubis yang dipilih
    public function inkubis()
    {
        return $this->belongsTo(InkubisProgram::class, 'inkubis_program_id');
    }

    public function assessors()
    {
        return $this->belongsToMany(User::class, 'inkubis_registration_assessors', 'form_pendaftaran_id', 'user_id')
            ->withPivot('assigned_by')->withTimestamps();
    }

    public function assessments()
    {
        return $this->hasMany(InkubisRegistrationAssessment::class, 'form_pendaftaran_id');
    }
}
