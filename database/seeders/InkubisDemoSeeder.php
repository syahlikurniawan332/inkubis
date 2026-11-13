<?php

namespace Database\Seeders;

use App\Models\InkubisProgram;
use App\Models\InkubisSelectionCriterion;
use App\Models\InkubisProgressReport;
use App\Models\InkubisStage;
use App\Models\InkubisTenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Support\DefaultProgressIndicators;

class InkubisDemoSeeder extends Seeder
{
    public function run(): void
    {
        $program = $this->resolveProgram();

        DB::transaction(function () use ($program) {
            $this->seedCriteria($program);
            DefaultProgressIndicators::seedFor($program);
            $this->seedTenants($program);
        });
    }

    private function resolveProgram(): InkubisProgram
    {
        $program = InkubisProgram::query()->orderBy('id')->first();

        if ($program) {
            return $program;
        }

        $stage = InkubisStage::query()->firstOrNew([
            'tahapan_inkubasi' => 'Pra-Inkubasi',
        ]);
        $stage->forceFill([
            'deskripsi' => 'Tahap awal untuk Seleksi Calon Tenant.',
        ])->save();

        $program = new InkubisProgram();
        $program->forceFill([
            'tahapan_inkubasi_id' => $stage->id,
            'tanggal_penyelenggaraan' => now()->startOfDay(),
            'nama_program' => 'Program Inkubasi Demo 2026',
            'deskripsi' => 'Program contoh untuk pengujian alur seleksi dan penilaian akhir tenant.',
            'pra_kewirausahaan' => false,
        ])->save();

        return $program;
    }

    private function seedCriteria(InkubisProgram $program): void
    {
        $criteria = [
            [
                'name' => 'Kelayakan model bisnis',
                'description' => 'Menilai kejelasan masalah, solusi, sumber pendapatan, struktur biaya, dan keberlanjutan model usaha.',
                'weight' => 20,
            ],
            [
                'name' => 'Keunikan dan nilai tambah produk',
                'description' => 'Menilai diferensiasi produk, manfaat bagi pelanggan, inovasi, dan keunggulan dibandingkan produk sejenis.',
                'weight' => 20,
            ],
            [
                'name' => 'Potensi pasar dan strategi pemasaran',
                'description' => 'Menilai kejelasan target pasar, ukuran peluang, validasi pelanggan, serta saluran penjualan dan promosi.',
                'weight' => 20,
            ],
            [
                'name' => 'Kesiapan produksi dan operasional',
                'description' => 'Menilai proses produksi, kapasitas, teknologi, bahan baku, konsistensi mutu, dan kemampuan memenuhi permintaan.',
                'weight' => 15,
            ],
            [
                'name' => 'Kapasitas dan kompetensi tim',
                'description' => 'Menilai pembagian peran, pengalaman, keterampilan, dan kemampuan tim menjalankan rencana pengembangan usaha.',
                'weight' => 15,
            ],
            [
                'name' => 'Komitmen dan kebutuhan inkubasi',
                'description' => 'Menilai kesediaan mengikuti program, sasaran pengembangan, keterbukaan terhadap pendampingan, dan relevansi kebutuhan inkubasi.',
                'weight' => 10,
            ],
        ];

        foreach ($criteria as $index => $criterion) {
            InkubisSelectionCriterion::updateOrCreate(
                [
                    'inkubis_program_id' => $program->id,
                    'name' => $criterion['name'],
                ],
                [
                    'description' => $criterion['description'],
                    'weight' => $criterion['weight'],
                    'sort_order' => $index + 1,
                    'active' => true,
                ]
            );
        }
    }

    private function seedTenants(InkubisProgram $program): void
    {
        $tenants = [
            [
                'user' => [
                    'name' => 'Demo Tenant Dapur Andaliman',
                    'email' => 'tenant.demo1@inkubis.test',
                ],
                'profile' => [
                    'nama_tenant' => 'Dapur Andaliman Medan',
                    'brand_name' => 'Dapur Andaliman',
                    'jenis_produk' => 'Makanan & Minuman',
                    'deskripsi' => 'Usaha pangan olahan khas Sumatera Utara berbahan andaliman dengan fokus pada produk siap saji.',
                    'business_started_year' => 2022,
                    'phone' => '081200000101',
                    'email' => 'halo@dapurandaliman.demo',
                    'address' => 'Jalan Industri Demo Nomor 10',
                    'city' => 'Kota Medan',
                    'province' => 'Sumatera Utara',
                    'district' => 'Medan Amplas',
                    'postal_code' => '20229',
                    'legal_form' => 'Perorangan',
                    'legal_status' => 'proses',
                    'product_name' => 'Sambal Andaliman Siap Saji',
                    'product_market_status' => 'dipasarkan',
                    'production_capacity_value' => 600,
                    'production_capacity_unit' => 'botol/bulan',
                    'technology_used' => 'Pengolahan semiotomatis dan pengemasan vacuum sealer.',
                    'competitive_advantage' => 'Cita rasa khas Sumatera Utara dengan bahan baku lokal.',
                    'target_market' => 'Keluarga muda, toko oleh-oleh, dan pelanggan marketplace.',
                    'marketing_channels' => ['marketplace', 'reseller', 'media_sosial'],
                    'monthly_revenue_range' => '5_25',
                    'employee_count' => 4,
                    'business_goals' => 'Meningkatkan kapasitas produksi dan memperluas jaringan reseller.',
                    'incubation_needs' => ['pemasaran', 'produksi', 'legalitas'],
                    'social_media' => [['type' => 'instagram', 'value' => '@dapurandaliman.demo']],
                ],
            ],
            [
                'user' => [
                    'name' => 'Demo Tenant Kreasi Oleokimia',
                    'email' => 'tenant.demo2@inkubis.test',
                ],
                'profile' => [
                    'nama_tenant' => 'Kreasi Oleokimia Medan',
                    'brand_name' => 'Kreasi Oleokimia',
                    'jenis_produk' => 'Kimia',
                    'deskripsi' => 'Usaha produk pembersih rumah tangga berbasis turunan minyak nabati dengan formulasi ramah lingkungan.',
                    'business_started_year' => 2023,
                    'phone' => '081200000202',
                    'email' => 'halo@kreasi-oleokimia.demo',
                    'address' => 'Jalan Laboratorium Demo Nomor 8',
                    'city' => 'Kota Medan',
                    'province' => 'Sumatera Utara',
                    'district' => 'Medan Deli',
                    'postal_code' => '20242',
                    'legal_form' => 'Perorangan',
                    'legal_status' => 'proses',
                    'product_name' => 'Pembersih Serbaguna Nabati',
                    'product_market_status' => 'uji_pasar',
                    'production_capacity_value' => 400,
                    'production_capacity_unit' => 'liter/bulan',
                    'technology_used' => 'Pencampuran batch kecil dengan kontrol formulasi dan pH.',
                    'competitive_advantage' => 'Bahan berbasis nabati, aroma ringan, dan kemasan isi ulang.',
                    'target_market' => 'Rumah tangga, usaha kuliner, dan jasa kebersihan di Kota Medan.',
                    'marketing_channels' => ['toko_fisik', 'media_sosial', 'b2b'],
                    'monthly_revenue_range' => 'di_bawah_5',
                    'employee_count' => 3,
                    'business_goals' => 'Menyelesaikan pengujian produk dan membangun jaringan pelanggan B2B.',
                    'incubation_needs' => ['produk', 'legalitas', 'keuangan'],
                    'social_media' => [['type' => 'instagram', 'value' => '@kreasioleokimia.demo']],
                ],
            ],
        ];

        foreach ($tenants as $tenantIndex => $row) {
            $user = User::query()->firstOrNew(['email' => $row['user']['email']]);
            $user->forceFill([
                'name' => $row['user']['name'],
                'password' => Hash::make('DemoTenant2026!'),
                'role' => 'tenant',
                'email_verified_at' => now(),
            ])->save();

            $tenant = InkubisTenant::query()->firstOrNew(['user_id' => $user->id]);
            $tenant->forceFill([
                'inkubis_program_id' => $program->id,
                ...$row['profile'],
            ])->save();

            $this->seedProgress($program, $tenant, $tenantIndex);
        }
    }

    private function seedProgress(InkubisProgram $program, InkubisTenant $tenant, int $tenantIndex): void
    {
        $indicators = $program->progressIndicators()->where('active', true)->get();
        foreach ([3, 2, 1] as $sequence => $monthsAgo) {
            $period = now()->subMonths($monthsAgo)->startOfMonth();
            $report = InkubisProgressReport::updateOrCreate(
                ['inkubis_tenant_id' => $tenant->id, 'period_type' => 'monthly', 'period_start' => $period->toDateString()],
                [
                    'inkubis_program_id' => $program->id,
                    'period_end' => $period->copy()->endOfMonth(),
                    'status' => 'validated',
                    'achievement_summary' => 'Peningkatan konsistensi produksi, pemasaran digital, dan pencatatan usaha pada periode ini.',
                    'obstacles' => $sequence === 0 ? 'Kapasitas produksi dan jangkauan promosi masih terbatas.' : 'Tindak lanjut pemasaran memerlukan penguatan.',
                    'next_plan' => 'Meningkatkan realisasi KPI dan menindaklanjuti rekomendasi pendamping.',
                    'submitted_at' => $period->copy()->endOfMonth()->subDay(),
                    'validated_at' => $period->copy()->endOfMonth(),
                ]
            );
            foreach ($indicators as $indicatorIndex => $indicator) {
                $actual = min(96, 54 + ($sequence * 11) + ($tenantIndex * 4) + ($indicatorIndex % 3));
                $report->values()->updateOrCreate(
                    ['inkubis_progress_indicator_id' => $indicator->id],
                    [
                        'indicator_name' => $indicator->name,
                        'category' => $indicator->category,
                        'input_type' => $indicator->input_type,
                        'unit' => $indicator->unit,
                        'direction' => $indicator->direction,
                        'weight' => $indicator->weight,
                        'target_value' => 100,
                        'actual_value' => $actual,
                        'notes' => 'Data contoh untuk menampilkan tren monitoring tenant.',
                    ]
                );
            }
        }
    }
}
