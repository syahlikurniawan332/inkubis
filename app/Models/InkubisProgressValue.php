<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InkubisProgressValue extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['weight' => 'decimal:2', 'target_value' => 'decimal:2', 'actual_value' => 'decimal:2'];
    }

    public function report()
    {
        return $this->belongsTo(InkubisProgressReport::class, 'inkubis_progress_report_id');
    }

    public function indicator()
    {
        return $this->belongsTo(InkubisProgressIndicator::class, 'inkubis_progress_indicator_id');
    }
}
