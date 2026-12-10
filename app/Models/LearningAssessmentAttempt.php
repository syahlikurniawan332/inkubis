<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningAssessmentAttempt extends Model
{
    protected $fillable = [
        'user_id', 'learning_material_id', 'type', 'attempt_number', 'question_ids',
        'answers', 'score', 'passed', 'started_at', 'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'question_ids' => 'array', 'answers' => 'array', 'passed' => 'boolean',
            'started_at' => 'datetime', 'submitted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(LearningMaterial::class, 'learning_material_id');
    }
}
