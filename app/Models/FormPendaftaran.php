<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FormPendaftaran extends Model
{
    /** @use HasFactory<\Database\Factories\FormPendaftaranFactory> */
    use HasFactory;

    public const DOCUMENT_REQUIREMENTS = [
        [
            'title' => 'Proposal atau Profil Usaha',
            'required' => true,
            'description' => 'Jelaskan profil usaha, produk, target pasar, proses produksi, kendala utama, dan rencana pengembangan.',
        ],
        [
            'title' => 'NIB atau Dokumen Legalitas Usaha',
            'required' => false,
            'description' => 'Lampirkan jika sudah tersedia. Ketiadaan legalitas dapat dijelaskan di dalam proposal.',
        ],
        [
            'title' => 'Katalog Produk dan Izin/Sertifikat Produk',
            'required' => false,
            'description' => 'Sertakan foto atau katalog produk serta PIRT, halal, merek, atau sertifikat lain jika sudah dimiliki.',
        ],
        [
            'title' => 'Ringkasan Penjualan atau Keuangan Usaha',
            'required' => false,
            'description' => 'Boleh berupa rekap sederhana untuk membantu penilai memahami kondisi dan perkembangan usaha.',
        ],
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'submitted_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function schedule()
    {
        return $this->belongsTo(JadwalPendaftaran::class, 'jadwal_pendaftaran_id');
    }

    // relasi ke user yang mengisi form pendaftaran
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // relasi ke program inkubis yang dipilih
    public function inkubis()
    {
        return $this->belongsTo(InkubisProgram::class, 'inkubis_program_id');
    }

    public function stages()
    {
        return $this->hasMany(InkubisRegistrationStage::class, 'form_pendaftaran_id');
    }

    public function histories()
    {
        return $this->hasMany(InkubisRegistrationHistory::class, 'form_pendaftaran_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
