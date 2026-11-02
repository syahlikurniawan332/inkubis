<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class JadwalPendaftaran extends Model
{
    protected $table = 'jadwal_pendaftaran';

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', 'buka')
            ->where('tanggal_buka', '<=', now())
            ->where('tanggal_tutup', '>=', now());
    }

    public function isOpen(): bool
    {
        return static::open()->whereKey($this->id)->exists();
    }

    public function inkubis()
    {
        return $this->belongsTo(InkubisProgram::class, 'inkubis_program_id');
    }
}
