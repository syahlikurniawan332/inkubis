<?php

namespace Database\Seeders;

use App\Models\LearningClassical;
use App\Models\LearningMaterial;
use App\Models\LearningStage;
use App\Models\LearningSubmaterial;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LearningContentSeeder extends Seeder
{
    public function run(): void
    {
        $curriculum = [
            'pra-inkubasi' => [
                'Pra Klasikal 1 — Pengenalan Program' => [
                    'Mengenal Program Inkubasi' => ['Apa itu inkubasi bisnis?', 'Bagaimana tahapan program Inkubis?', 'Apa peran dan komitmen peserta?'],
                    'Kesiapan Mengikuti Inkubasi' => ['Apa yang perlu dipersiapkan peserta?', 'Bagaimana menilai kondisi awal usaha?', 'Bagaimana menyusun target selama program?'],
                ],
                'Pra Klasikal 2 — Persiapan Ide dan Usaha' => [
                    'Identifikasi Masalah dan Peluang' => ['Bagaimana menemukan masalah pelanggan?', 'Bagaimana menentukan peluang usaha?', 'Bagaimana memilih ide yang layak diuji?'],
                    'Validasi Awal Ide Usaha' => ['Apa itu validasi ide?', 'Bagaimana mewawancarai calon pelanggan?', 'Bagaimana mengambil keputusan dari hasil validasi?'],
                ],
                'Pra Klasikal 3 — Seleksi dan Persiapan Program' => [
                    'Profil dan Proposal Usaha' => ['Apa saja isi profil usaha?', 'Bagaimana menyusun proposal usaha?', 'Bagaimana mempresentasikan proposal?'],
                    'Verifikasi dan Kontrak Inkubasi' => ['Bagaimana proses seleksi tenant?', 'Apa yang diperiksa saat verifikasi usaha?', 'Apa isi dan fungsi kontrak inkubasi?'],
                ],
            ],
            'inkubasi' => [
                'Klasikal 1 — Fondasi Pengelolaan Usaha' => [
                    'Business Model Canvas (BMC) untuk IKM' => ['Materi Business Model Canvas (BMC) untuk IKM'],
                    'Penguatan Branding Dasar dan Identitas Produk IKM' => ['Materi branding dasar dan identitas produk IKM'],
                    'SOP Dasar Produksi dan Alur Kerja Produksi IKM' => ['Materi SOP dasar produksi dan alur kerja produksi IKM'],
                    'Membuat Kemasan Produk yang Menarik dan Label Dasar' => ['Materi kemasan produk dan label dasar'],
                    'Manajemen Stok Bahan Baku dan Persediaan IKM' => ['Materi manajemen stok bahan baku dan persediaan IKM'],
                    'Pengembangan Produk dan Inovasi Produk IKM' => ['Materi pengembangan dan inovasi produk IKM'],
                    'Manajemen Keuangan, HPP dan Penetapan Harga Jual IKM' => ['Materi manajemen keuangan, HPP, dan harga jual IKM'],
                    'Sumber Daya Manusia yang Mendukung Operasional IKM' => ['Materi sumber daya manusia dan operasional IKM'],
                ],
                'Klasikal 2 — Pemasaran dan Legalitas' => [],
                'Klasikal 3 — Pengembangan Pasar dan Kemitraan' => [],
            ],
            'pasca-inkubasi' => [
                'Pasca Klasikal 1 — Transisi dan Evaluasi' => [
                    'Kelulusan dan Rencana Lanjutan' => ['Apa arti selesai mengikuti inkubasi?', 'Bagaimana mengevaluasi hasil program?', 'Bagaimana menyusun rencana usaha setelah inkubasi?'],
                    'Monitoring Kinerja Usaha' => ['Indikator usaha apa yang perlu dipantau?', 'Bagaimana membuat laporan perkembangan sederhana?', 'Bagaimana menentukan perbaikan dari hasil evaluasi?'],
                ],
                'Pasca Klasikal 2 — Pertumbuhan Usaha' => [
                    'Pengembangan dan Peningkatan Skala Usaha' => ['Kapan usaha siap dikembangkan?', 'Bagaimana menambah pasar, produk, atau kapasitas?', 'Bagaimana mengendalikan risiko pertumbuhan?'],
                    'Akses Pendanaan Lanjutan' => ['Bagaimana menilai kebutuhan pendanaan pertumbuhan?', 'Bagaimana menyiapkan laporan dan kasus bisnis?', 'Bagaimana menghadapi penilaian calon pemberi dana?'],
                ],
                'Pasca Klasikal 3 — Jejaring Alumni' => [
                    'Jejaring dan Kolaborasi Usaha' => ['Mengapa jejaring alumni dibutuhkan?', 'Bagaimana membangun kerja sama antar-tenant?', 'Bagaimana menjaga hubungan dengan mitra usaha?'],
                    'Keberlanjutan Pendampingan' => ['Dukungan apa yang masih tersedia setelah inkubasi?', 'Bagaimana menyiapkan konsultasi yang efektif?', 'Bagaimana menindaklanjuti hasil pendampingan?'],
                ],
            ],
        ];

        DB::transaction(function () use ($curriculum) {
            foreach ($curriculum as $stageSlug => $classicals) {
                $stage = LearningStage::query()->where('slug', $stageSlug)->firstOrFail();
                foreach ($classicals as $classicalIndex => $materials) {
                    $sortOrder = array_search($classicalIndex, array_keys($classicals), true) + 1;
                    $classicalName = $stageSlug === 'inkubasi' ? 'Klasikal '.$sortOrder : $classicalIndex;
                    $classical = LearningClassical::query()->updateOrCreate(
                        ['learning_stage_id' => $stage->id, 'sort_order' => $sortOrder],
                        ['name' => $classicalName, 'description' => null]
                    );
                    foreach ($materials as $materialTitle => $content) {
                        $material = LearningMaterial::query()->firstOrCreate(
                            ['learning_classical_id' => $classical->id, 'title' => $materialTitle],
                            ['description' => null, 'sort_order' => $classical->materials()->max('sort_order') + 1, 'is_published' => false]
                        );

                        $submaterials = $this->isSubmaterialList($content)
                            ? $content
                            : ['Pembahasan Utama' => $content];

                        foreach ($submaterials as $submaterialTitle => $lessons) {
                            $submaterial = LearningSubmaterial::query()->firstOrCreate(
                                ['learning_material_id' => $material->id, 'title' => $submaterialTitle],
                                ['description' => null, 'sort_order' => $material->submaterials()->max('sort_order') + 1, 'is_published' => false]
                            );
                            foreach ($lessons as $index => $lessonTitle) {
                                $submaterial->lessons()->firstOrCreate(
                                    ['title' => $lessonTitle],
                                    [
                                        'learning_material_id' => $material->id,
                                        'description' => null,
                                        'drive_url' => null,
                                        'sort_order' => $index + 1,
                                    ]
                                );
                            }
                        }
                    }
                }
            }
        });
    }

    private function isSubmaterialList(array $content): bool
    {
        return ! array_is_list($content);
    }
}
