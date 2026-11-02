<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningSubmaterial extends Model
{
    protected $fillable = ['learning_material_id', 'title', 'description', 'sort_order', 'is_published'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(LearningMaterial::class, 'learning_material_id');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(LearningLesson::class)->orderBy('sort_order')->orderBy('id');
    }
}
