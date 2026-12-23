<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningQuestion extends Model
{
    protected $fillable = [
        'learning_question_bank_id',
        'prompt',
        'option_a',
        'option_b',
        'option_c',
        'option_d',
        'option_e',
        'correct_option',
        'explanation',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(LearningQuestionBank::class, 'learning_question_bank_id');
    }
}
