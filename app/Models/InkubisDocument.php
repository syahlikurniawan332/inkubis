<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InkubisDocument extends Model
{
    /** @use HasFactory<\Database\Factories\InkubisDocumentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['validated_at' => 'datetime'];
    }

    public function scopeVisibleTo($query, User $user)
    {
        if (in_array($user->role, ['admin', 'super_admin'])) {
            return $query;
        }
        if ($user->role === 'staff') {
            return $query->whereIn('inkubis_program_id', $user->staffPrograms()->select('inkubis_programs.id'));
        }
        $tenant = $user->role === 'tenant' ? $user->tenant : null;
        if (! $tenant) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('inkubis_program_id', $tenant->inkubis_program_id)
            ->where('visibility', '!=', 'Inkubis_Tim')
            ->where(function ($query) use ($user, $tenant) {
                $query->where('user_id', $user->id)->orWhere('visibility', 'Public')
                    ->orWhereHas('accessibleTenants', fn ($query) => $query->where('inkubis_tenants.id', $tenant->id));
            });
    }

    // Siapa yang mengunggah dokumen
    public function uploader()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Dokumen ini milik program mana
    public function program()
    {
        return $this->belongsTo(InkubisProgram::class, 'inkubis_program_id');
    }

    public function stage()
    {
        return $this->belongsTo(InkubisStage::class, 'tahapan_inkubasi_id');
    }

    public function accessibleTenants()
    {
        return $this->belongsToMany(InkubisTenant::class, 'inkubis_document_accesses', 'inkubis_document_id', 'tenant_id')
            ->withTimestamps();
    }
}
