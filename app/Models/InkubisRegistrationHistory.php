<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InkubisRegistrationHistory extends Model
{
    protected $guarded = [];

    public function registration()
    {
        return $this->belongsTo(FormPendaftaran::class, 'form_pendaftaran_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
