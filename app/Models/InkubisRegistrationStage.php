<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InkubisRegistrationStage extends Model
{
    public const STAGES = ['documents', 'interview', 'field_validation'];

    protected $guarded = [];

    protected $hidden = ['internal_notes'];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function registration()
    {
        return $this->belongsTo(FormPendaftaran::class, 'form_pendaftaran_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
