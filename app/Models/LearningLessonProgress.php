<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningLessonProgress extends Model
{
    protected $table = 'learning_lesson_progress';

    protected $fillable = ['user_id', 'learning_lesson_id', 'opened_at', 'completed_at'];

    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(LearningLesson::class, 'learning_lesson_id');
    }
}
