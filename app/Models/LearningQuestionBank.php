<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningQuestionBank extends Model
{
    protected $fillable = [
        'learning_classical_id',
        'learning_material_id',
        'name',
        'description',
    ];

    public function classical(): BelongsTo
    {
        return $this->belongsTo(LearningClassical::class, 'learning_classical_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(LearningMaterial::class, 'learning_material_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(LearningQuestion::class)->orderBy('sort_order')->orderBy('id');
    }
}
