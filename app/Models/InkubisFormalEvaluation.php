<?php

namespace App\Models;

use App\Support\FormalEvaluationTemplate;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InkubisFormalEvaluation extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'baseline_start' => 'date',
            'baseline_end' => 'date',
            'evaluation_start' => 'date',
            'evaluation_end' => 'date',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'finalized_at' => 'datetime',
        ];
    }

    public function program()
    {
        return $this->belongsTo(InkubisProgram::class, 'inkubis_program_id');
    }

    public function tenant()
    {
        return $this->belongsTo(InkubisTenant::class, 'inkubis_tenant_id');
    }

    public function opener()
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function evidences()
    {
        return $this->hasMany(InkubisFormalEvaluationEvidence::class, 'inkubis_formal_evaluation_id');
    }

    public function getTemplateAttribute(): ?array
    {
        return FormalEvaluationTemplate::get($this->template_key);
    }
}
