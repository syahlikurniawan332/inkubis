<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InkubisProgressReport extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'submitted_at' => 'datetime',
            'validated_at' => 'datetime',
        ];
    }

    public function tenant()
    {
        return $this->belongsTo(InkubisTenant::class, 'inkubis_tenant_id');
    }

    public function program()
    {
        return $this->belongsTo(InkubisProgram::class, 'inkubis_program_id');
    }

    public function values()
    {
        return $this->hasMany(InkubisProgressValue::class, 'inkubis_progress_report_id');
    }

    public function evidences()
    {
        return $this->hasMany(InkubisProgressEvidence::class, 'inkubis_progress_report_id');
    }

    public function validator()
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
