<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InkubisFormalEvaluationEvidence extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $table = 'inkubis_formal_evaluation_evidences';

    public function evaluation()
    {
        return $this->belongsTo(InkubisFormalEvaluation::class, 'inkubis_formal_evaluation_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
