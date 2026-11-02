<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningLesson extends Model
{
    protected $fillable = ['learning_material_id', 'learning_submaterial_id', 'title', 'description', 'drive_url', 'sort_order'];

    public function material(): BelongsTo
    {
        return $this->belongsTo(LearningMaterial::class, 'learning_material_id');
    }

    public function submaterial(): BelongsTo
    {
        return $this->belongsTo(LearningSubmaterial::class, 'learning_submaterial_id');
    }
}
