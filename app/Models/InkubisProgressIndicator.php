<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InkubisProgressIndicator extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'weight' => 'decimal:2'];
    }

    public function program()
    {
        return $this->belongsTo(InkubisProgram::class, 'inkubis_program_id');
    }
}
