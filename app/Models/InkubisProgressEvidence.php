<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InkubisProgressEvidence extends Model
{
    protected $table = 'inkubis_progress_evidences';

    protected $guarded = [];

    public function report()
    {
        return $this->belongsTo(InkubisProgressReport::class, 'inkubis_progress_report_id');
    }
}
