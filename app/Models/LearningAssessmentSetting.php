<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningAssessmentSetting extends Model
{
    protected $fillable = [
        'learning_classical_id',
        'learning_material_id',
        'pre_question_count',
        'post_question_count',
        'duration_minutes',
        'max_attempts',
        'passing_score',
        'randomize_questions',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'randomize_questions' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function classical(): BelongsTo
    {
        return $this->belongsTo(LearningClassical::class, 'learning_classical_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(LearningMaterial::class, 'learning_material_id');
    }
}
