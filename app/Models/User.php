<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function tenant()
    {
        return $this->hasOne(InkubisTenant::class, 'user_id');
    }

    public function staffPrograms()
    {
        return $this->belongsToMany(InkubisProgram::class, 'inkubis_program_staff', 'user_id', 'inkubis_program_id')
            ->withTimestamps();
    }

    public function assignedRegistrations()
    {
        return $this->belongsToMany(FormPendaftaran::class, 'inkubis_registration_assessors', 'user_id', 'form_pendaftaran_id')
            ->withPivot('assigned_by')->withTimestamps();
    }

    public function registrationAssessments()
    {
        return $this->hasMany(InkubisRegistrationAssessment::class, 'assessor_id');
    }
}
