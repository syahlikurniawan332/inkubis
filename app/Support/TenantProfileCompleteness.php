<?php

namespace App\Support;

use App\Models\InkubisTenant;

class TenantProfileCompleteness
{
    public static function calculate(?InkubisTenant $tenant): array
    {
        if (! $tenant) {
            return [
                'score' => 0,
                'complete' => false,
                'missingCount' => 1,
                'sections' => [],
            ];
        }

        $sections = [
            self::section('identity', 'Identitas usaha', [
                'Merek usaha' => filled($tenant->brand_name),
                'Tahun mulai usaha' => filled($tenant->business_started_year),
                'Nomor WhatsApp' => filled($tenant->phone),
                'Email bisnis' => filled($tenant->email),
                'Alamat usaha' => filled($tenant->address),
                'Kota/kabupaten' => filled($tenant->city),
                'Kecamatan' => filled($tenant->district),
                'Provinsi' => filled($tenant->province),
            ]),
            self::section('product', 'Produk dan produksi', [
                'Nama produk utama' => filled($tenant->product_name),
                'Deskripsi usaha' => filled($tenant->deskripsi),
                'Status produk di pasar' => filled($tenant->product_market_status),
                'Keunggulan produk' => filled($tenant->competitive_advantage),
                'Kapasitas produksi' => filled($tenant->production_capacity_value) && filled($tenant->production_capacity_unit),
            ]),
            self::section('market', 'Pasar dan penjualan', [
                'Target pasar' => filled($tenant->target_market),
                'Saluran pemasaran' => count($tenant->marketing_channels ?? []) > 0,
                'Rentang omzet bulanan' => filled($tenant->monthly_revenue_range),
            ]),
            self::section('management', 'Tim dan tujuan', [
                'Jumlah tenaga kerja' => $tenant->employee_count !== null,
                'Target pengembangan usaha' => filled($tenant->business_goals),
                'Kebutuhan inkubasi' => count($tenant->incubation_needs ?? []) > 0,
            ]),
            self::section('legal', 'Legalitas usaha', [
                'Status legalitas' => filled($tenant->legal_status),
                'NIB' => $tenant->legal_status !== 'terbit' || filled($tenant->nib),
            ]),
            self::section('media', 'Identitas visual', [
                'Logo usaha' => filled($tenant->logo_path),
                'Foto produk' => count($tenant->product_photos ?? []) > 0,
            ]),
        ];

        $total = collect($sections)->sum('total');
        $completed = collect($sections)->sum('completed');
        $missingCount = $total - $completed;

        return [
            'score' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
            'complete' => $missingCount === 0,
            'missingCount' => $missingCount,
            'sections' => $sections,
        ];
    }

    public static function options(): array
    {
        return [
            'businessClusters' => InkubisTenant::BUSINESS_CLUSTERS,
            'legalStatuses' => [
                ['value' => 'belum', 'label' => 'Belum memiliki legalitas'],
                ['value' => 'proses', 'label' => 'Sedang dalam proses'],
                ['value' => 'terbit', 'label' => 'Sudah terbit'],
            ],
            'legalForms' => ['Perorangan', 'UD', 'CV', 'PT', 'Koperasi', 'Yayasan', 'Lainnya'],
            'productMarketStatuses' => [
                ['value' => 'ide', 'label' => 'Masih berupa ide'],
                ['value' => 'prototipe', 'label' => 'Prototipe / contoh produk'],
                ['value' => 'uji_pasar', 'label' => 'Sedang uji pasar'],
                ['value' => 'dipasarkan', 'label' => 'Sudah dipasarkan'],
            ],
            'marketingChannels' => [
                ['value' => 'toko_fisik', 'label' => 'Toko fisik'],
                ['value' => 'reseller', 'label' => 'Reseller / distributor'],
                ['value' => 'marketplace', 'label' => 'Marketplace'],
                ['value' => 'media_sosial', 'label' => 'Media sosial'],
                ['value' => 'website', 'label' => 'Website sendiri'],
                ['value' => 'b2b', 'label' => 'Penjualan B2B'],
                ['value' => 'pameran', 'label' => 'Pameran / bazar'],
            ],
            'revenueRanges' => [
                ['value' => 'belum_ada', 'label' => 'Belum memiliki omzet'],
                ['value' => 'di_bawah_5', 'label' => 'Di bawah Rp5 juta'],
                ['value' => '5_25', 'label' => 'Rp5–25 juta'],
                ['value' => '25_100', 'label' => 'Rp25–100 juta'],
                ['value' => '100_500', 'label' => 'Rp100–500 juta'],
                ['value' => 'di_atas_500', 'label' => 'Di atas Rp500 juta'],
            ],
            'certifications' => [
                ['value' => 'halal', 'label' => 'Sertifikat Halal'],
                ['value' => 'spp_irt', 'label' => 'SPP-IRT'],
                ['value' => 'bpom', 'label' => 'BPOM'],
                ['value' => 'haki', 'label' => 'Merek / Kekayaan Intelektual'],
                ['value' => 'sni', 'label' => 'SNI'],
                ['value' => 'lainnya', 'label' => 'Sertifikasi lainnya'],
            ],
            'incubationNeeds' => [
                ['value' => 'produk', 'label' => 'Pengembangan produk'],
                ['value' => 'pemasaran', 'label' => 'Pemasaran dan branding'],
                ['value' => 'keuangan', 'label' => 'Keuangan dan HPP'],
                ['value' => 'legalitas', 'label' => 'Legalitas dan perizinan'],
                ['value' => 'sdm', 'label' => 'SDM dan SOP'],
                ['value' => 'teknologi', 'label' => 'Teknologi produksi'],
                ['value' => 'pembiayaan', 'label' => 'Akses pembiayaan'],
                ['value' => 'business_matching', 'label' => 'Business matching'],
            ],
        ];
    }

    private static function section(string $key, string $label, array $checks): array
    {
        $missing = collect($checks)->filter(fn (bool $complete) => ! $complete)->keys()->values()->all();

        return [
            'key' => $key,
            'label' => $label,
            'complete' => count($missing) === 0,
            'completed' => count($checks) - count($missing),
            'total' => count($checks),
            'missing' => $missing,
        ];
    }
}
