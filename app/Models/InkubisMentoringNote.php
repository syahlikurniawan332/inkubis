<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InkubisMentoringNote extends Model
{
    use HasFactory;

    protected $fillable = [
        'inkubis_program_id',
        'inkubis_tenant_id',
        'staff_id',
        'activity_date',
        'topic',
        'notes',
        'follow_up_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'follow_up_date' => 'date',
        ];
    }

    public function program()
    {
        return $this->belongsTo(InkubisProgram::class, 'inkubis_program_id');
    }

    public function tenant()
    {
        return $this->belongsTo(InkubisTenant::class, 'inkubis_tenant_id');
    }

    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id');
    }
}
