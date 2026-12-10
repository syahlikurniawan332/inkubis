<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningClassical extends Model
{
    protected $fillable = ['learning_stage_id', 'name', 'description', 'sort_order'];

    public function stage(): BelongsTo
    {
        return $this->belongsTo(LearningStage::class, 'learning_stage_id');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(LearningMaterial::class)->orderBy('sort_order')->orderBy('id');
    }

    public function questionBanks(): HasMany
    {
        return $this->hasMany(LearningQuestionBank::class);
    }

    public function assessmentSettings(): HasMany
    {
        return $this->hasMany(LearningAssessmentSetting::class);
    }
}
