<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PostIncubationPeriod extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'due_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function program()
    {
        return $this->belongsTo(InkubisProgram::class, 'inkubis_program_id');
    }

    public function reports()
    {
        return $this->hasMany(PostIncubationReport::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
