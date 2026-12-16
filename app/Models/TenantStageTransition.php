<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TenantStageTransition extends Model
{
    protected function casts(): array
    {
        return [
            'effective_on' => 'date',
            'decided_at' => 'datetime',
            'applied_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function tenant()
    {
        return $this->belongsTo(InkubisTenant::class, 'inkubis_tenant_id');
    }

    public function fromStage()
    {
        return $this->belongsTo(InkubisStage::class, 'from_stage_id');
    }

    public function toStage()
    {
        return $this->belongsTo(InkubisStage::class, 'to_stage_id');
    }

    public function decidedBy()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function cancelledBy()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
