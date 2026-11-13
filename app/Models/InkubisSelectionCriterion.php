<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InkubisSelectionCriterion extends Model
{
    protected $fillable = [
        'inkubis_program_id',
        'name',
        'description',
        'weight',
        'sort_order',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'float',
            'active' => 'boolean',
        ];
    }

    public function program()
    {
        return $this->belongsTo(InkubisProgram::class, 'inkubis_program_id');
    }

    public function scores()
    {
        return $this->hasMany(InkubisRegistrationScore::class, 'criterion_id');
    }
}
