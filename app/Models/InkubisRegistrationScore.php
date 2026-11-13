<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InkubisRegistrationScore extends Model
{
    protected $fillable = ['assessment_id', 'criterion_id', 'score', 'notes'];

    protected function casts(): array
    {
        return ['score' => 'float'];
    }

    public function assessment()
    {
        return $this->belongsTo(InkubisRegistrationAssessment::class, 'assessment_id');
    }

    public function criterion()
    {
        return $this->belongsTo(InkubisSelectionCriterion::class, 'criterion_id');
    }
}
