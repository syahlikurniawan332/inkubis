<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PostIncubationReport extends Model
{
    use HasFactory;

    public const EDITABLE_STATUSES = ['draft', 'revision_required'];

    protected function casts(): array
    {
        return [
            'revenue_amount' => 'decimal:2',
            'production_quantity' => 'decimal:2',
            'sold_quantity' => 'decimal:2',
            'employee_count' => 'integer',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function period()
    {
        return $this->belongsTo(PostIncubationPeriod::class, 'post_incubation_period_id');
    }

    public function tenant()
    {
        return $this->belongsTo(InkubisTenant::class, 'inkubis_tenant_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isEditable(): bool
    {
        return in_array($this->status, self::EDITABLE_STATUSES, true);
    }

    public function hasCoreMetrics(): bool
    {
        return $this->revenue_amount !== null
            && $this->production_quantity !== null
            && filled($this->production_unit)
            && $this->sold_quantity !== null
            && $this->employee_count !== null;
    }
}
