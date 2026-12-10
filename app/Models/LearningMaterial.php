<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LearningMaterial extends Model
{
    protected $fillable = ['learning_classical_id', 'title', 'description', 'sort_order', 'is_published'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public function classical(): BelongsTo
    {
        return $this->belongsTo(LearningClassical::class, 'learning_classical_id');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(LearningLesson::class)->orderBy('sort_order')->orderBy('id');
    }

    public function submaterials(): HasMany
    {
        return $this->hasMany(LearningSubmaterial::class)->orderBy('sort_order')->orderBy('id');
    }

    public function questionBanks(): HasMany
    {
        return $this->hasMany(LearningQuestionBank::class);
    }

    public function assessmentSetting(): HasOne
    {
        return $this->hasOne(LearningAssessmentSetting::class);
    }
}
