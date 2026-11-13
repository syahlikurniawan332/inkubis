<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InkubisRegistrationAssessment extends Model
{
    protected $fillable = [
        'form_pendaftaran_id',
        'assessor_id',
        'notes',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime'];
    }

    public function registration()
    {
        return $this->belongsTo(FormPendaftaran::class, 'form_pendaftaran_id');
    }

    public function assessor()
    {
        return $this->belongsTo(User::class, 'assessor_id');
    }

    public function scores()
    {
        return $this->hasMany(InkubisRegistrationScore::class, 'assessment_id');
    }
}
