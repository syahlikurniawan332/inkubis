<?php

return [
    'templates' => [
        'financial' => [
            'title' => 'Kinerja dan Keberlangsungan Usaha',
            'short_title' => 'Kinerja Keuangan',
            'description' => 'Evaluasi arus kas, omzet, margin keuntungan, serta kesiapan dan akses pembiayaan usaha.',
            'default_phase' => 'Klasikal 3 / Pascainkubasi',
            'accent' => 'emerald',
            'sections' => [
                [
                    'key' => 'cash_flow',
                    'title' => 'Perubahan Arus Kas Usaha',
                    'description' => 'Bandingkan arus kas dan keteraturan pencatatan pada periode awal dan periode evaluasi.',
                    'evidence_title' => 'Rekap kas, buku kas, atau ekspor aplikasi keuangan',
                    'fields' => [
                        ['key' => 'cash_flow_lines', 'label' => 'Perbandingan arus kas', 'type' => 'repeater', 'columns' => [
                            ['key' => 'item', 'label' => 'Uraian', 'type' => 'text'],
                            ['key' => 'baseline', 'label' => 'Periode awal (Rp)', 'type' => 'currency'],
                            ['key' => 'evaluation', 'label' => 'Periode evaluasi (Rp)', 'type' => 'currency'],
                        ], 'default_rows' => [
                            ['item' => 'Saldo kas awal'], ['item' => 'Penerimaan kas operasional'], ['item' => 'Pengeluaran kas operasional'],
                            ['item' => 'Arus kas bersih'], ['item' => 'Penerimaan kas lainnya'], ['item' => 'Pengeluaran kas lainnya'], ['item' => 'Saldo kas akhir'],
                        ]],
                        ['key' => 'recording_baseline', 'label' => 'Kondisi pencatatan keuangan pada periode awal', 'type' => 'textarea'],
                        ['key' => 'recording_evaluation', 'label' => 'Kondisi pencatatan keuangan saat evaluasi', 'type' => 'textarea'],
                        ['key' => 'cash_flow_result', 'label' => 'Perkembangan arus kas bersih', 'type' => 'select', 'options' => ['Meningkat', 'Stabil', 'Menurun', 'Belum dapat dibandingkan']],
                        ['key' => 'recording_result', 'label' => 'Perkembangan pencatatan', 'type' => 'select', 'options' => ['Lebih teratur', 'Tetap', 'Belum teratur']],
                        ['key' => 'cash_flow_notes', 'label' => 'Keterangan hasil evaluasi', 'type' => 'textarea'],
                    ],
                ],
                [
                    'key' => 'turnover',
                    'title' => 'Pertumbuhan Omzet Usaha',
                    'description' => 'Gunakan periode yang sebanding. Sistem tidak menyamakan bulan dengan triwulan secara otomatis.',
                    'evidence_title' => 'Rekap omzet bulanan atau triwulanan',
                    'fields' => [
                        ['key' => 'turnover_baseline', 'label' => 'Total omzet periode awal', 'type' => 'currency'],
                        ['key' => 'months_baseline', 'label' => 'Jumlah bulan periode awal', 'type' => 'number', 'unit' => 'bulan'],
                        ['key' => 'turnover_evaluation', 'label' => 'Total omzet periode evaluasi', 'type' => 'currency'],
                        ['key' => 'months_evaluation', 'label' => 'Jumlah bulan periode evaluasi', 'type' => 'number', 'unit' => 'bulan'],
                        ['key' => 'turnover_result', 'label' => 'Perkembangan omzet', 'type' => 'select', 'options' => ['Meningkat', 'Stabil', 'Menurun', 'Belum dapat dibandingkan']],
                        ['key' => 'turnover_notes', 'label' => 'Keterangan perkembangan omzet', 'type' => 'textarea'],
                        ['key' => 'turnover_obstacles', 'label' => 'Faktor atau kendala yang memengaruhi omzet', 'type' => 'textarea'],
                    ],
                ],
                [
                    'key' => 'margin',
                    'title' => 'Perkembangan Margin Keuntungan',
                    'description' => 'Catat HPP dan harga jual produk yang sama pada dua periode pembanding.',
                    'evidence_title' => 'Perhitungan HPP, harga jual, dan margin produk',
                    'fields' => [
                        ['key' => 'margin_products', 'label' => 'Perbandingan margin produk', 'type' => 'repeater', 'columns' => [
                            ['key' => 'product', 'label' => 'Produk', 'type' => 'text'], ['key' => 'unit', 'label' => 'Satuan', 'type' => 'text'],
                            ['key' => 'baseline_hpp', 'label' => 'HPP awal', 'type' => 'currency'], ['key' => 'baseline_price', 'label' => 'Harga jual awal', 'type' => 'currency'],
                            ['key' => 'evaluation_hpp', 'label' => 'HPP evaluasi', 'type' => 'currency'], ['key' => 'evaluation_price', 'label' => 'Harga jual evaluasi', 'type' => 'currency'],
                        ]],
                        ['key' => 'margin_application', 'label' => 'Penerapan perhitungan HPP dan margin', 'type' => 'select', 'options' => ['Sudah diterapkan', 'Dalam proses', 'Belum diterapkan']],
                        ['key' => 'margin_notes', 'label' => 'Keterangan hasil evaluasi', 'type' => 'textarea'],
                    ],
                ],
                [
                    'key' => 'financing',
                    'title' => 'Kesiapan dan Akses Pembiayaan',
                    'description' => 'Nilai kecukupan modal, kebutuhan pengembangan, kesiapan dokumen, dan status akses pembiayaan.',
                    'evidence_title' => 'Dokumen persyaratan, pengajuan, atau bukti pembiayaan',
                    'fields' => [
                        ['key' => 'capital_sources', 'label' => 'Sumber modal usaha', 'type' => 'text'],
                        ['key' => 'operational_funding', 'label' => 'Kecukupan dana operasional', 'type' => 'select', 'options' => ['Mencukupi', 'Belum mencukupi', 'Belum dapat dipastikan']],
                        ['key' => 'development_plan', 'label' => 'Rencana pengembangan usaha', 'type' => 'textarea'],
                        ['key' => 'development_funding', 'label' => 'Kecukupan dana pengembangan', 'type' => 'select', 'options' => ['Mencukupi', 'Belum mencukupi', 'Belum dapat dipastikan']],
                        ['key' => 'financing_need', 'label' => 'Kebutuhan pembiayaan lembaga keuangan', 'type' => 'select', 'options' => ['Membutuhkan', 'Belum membutuhkan', 'Belum dapat dipastikan']],
                        ['key' => 'document_readiness', 'label' => 'Kesiapan dokumen pembiayaan', 'type' => 'select', 'options' => ['Siap', 'Perlu dilengkapi', 'Belum dievaluasi']],
                        ['key' => 'funding_support', 'label' => 'Modal atau bantuan selama inkubasi', 'type' => 'repeater', 'columns' => [
                            ['key' => 'support', 'label' => 'Jenis bantuan', 'type' => 'text'], ['key' => 'source', 'label' => 'Sumber', 'type' => 'text'], ['key' => 'use', 'label' => 'Pemanfaatan', 'type' => 'text'],
                        ]],
                        ['key' => 'financing_applications', 'label' => 'Pengajuan pembiayaan', 'type' => 'repeater', 'columns' => [
                            ['key' => 'institution', 'label' => 'Lembaga', 'type' => 'text'], ['key' => 'product', 'label' => 'Produk pembiayaan', 'type' => 'text'],
                            ['key' => 'purpose', 'label' => 'Tujuan', 'type' => 'text'], ['key' => 'status', 'label' => 'Status', 'type' => 'text'],
                        ]],
                        ['key' => 'financing_notes', 'label' => 'Hasil evaluasi dan tindak lanjut', 'type' => 'textarea'],
                    ],
                ],
            ],
        ],
        'business_capacity' => [
            'title' => 'Kapasitas Produksi, Legalitas, dan Pengembangan Usaha',
            'short_title' => 'Kapasitas & Legalitas',
            'description' => 'Evaluasi produk inovasi, legalitas, konsistensi produk, digitalisasi, keberlanjutan, branding, dan positioning.',
            'default_phase' => 'Klasikal 3 / Pascainkubasi',
            'accent' => 'indigo',
            'sections' => [
                [
                    'key' => 'innovation', 'title' => 'Kapasitas Produksi dan Produk Inovasi',
                    'description' => 'Catat proses pengembangan, produksi, penjualan, dan kontribusi produk inovasi.',
                    'evidence_title' => 'Foto produk, desain kemasan, RAB, catatan produksi, serta bukti penjualan',
                    'fields' => [
                        ['key' => 'innovation_product', 'label' => 'Nama produk inovasi', 'type' => 'text'],
                        ['key' => 'innovation_form', 'label' => 'Bentuk inovasi atau pengembangan', 'type' => 'textarea'],
                        ['key' => 'net_weight', 'label' => 'Berat atau isi bersih per kemasan', 'type' => 'text'],
                        ['key' => 'sales_unit', 'label' => 'Satuan penjualan', 'type' => 'text'],
                        ['key' => 'unit_hpp', 'label' => 'HPP per satuan', 'type' => 'currency'],
                        ['key' => 'unit_price', 'label' => 'Harga jual per satuan', 'type' => 'currency'],
                        ['key' => 'development_stage', 'label' => 'Tahap pengembangan', 'type' => 'select', 'options' => ['Uji coba', 'Penyempurnaan', 'Diproduksi', 'Dipasarkan']],
                        ['key' => 'produced_quantity', 'label' => 'Jumlah produk selama periode evaluasi', 'type' => 'number', 'unit' => 'satuan'],
                        ['key' => 'production_capacity', 'label' => 'Kemampuan produksi', 'type' => 'text', 'help' => 'Contoh: 500 kemasan per bulan'],
                        ['key' => 'production_pattern', 'label' => 'Pola produksi', 'type' => 'select', 'options' => ['Rutin', 'Berdasarkan pesanan', 'Uji coba', 'Belum diproduksi']],
                        ['key' => 'sold_quantity', 'label' => 'Jumlah produk terjual', 'type' => 'number', 'unit' => 'satuan'],
                        ['key' => 'innovation_turnover', 'label' => 'Omzet produk inovasi', 'type' => 'currency'],
                        ['key' => 'gross_profit', 'label' => 'Estimasi laba kotor', 'type' => 'currency'],
                        ['key' => 'marketing_channels', 'label' => 'Saluran pemasaran', 'type' => 'text'],
                        ['key' => 'customer_feedback', 'label' => 'Respons atau masukan pelanggan', 'type' => 'textarea'],
                        ['key' => 'innovation_outcome', 'label' => 'Hasil pengembangan produk', 'type' => 'select', 'options' => ['Diproduksi, dipasarkan, dan menghasilkan penjualan', 'Diproduksi tetapi belum menghasilkan penjualan', 'Tahap uji coba atau penyempurnaan', 'Belum dapat direalisasikan']],
                    ],
                ],
                [
                    'key' => 'legality', 'title' => 'Sertifikat dan Legalitas Usaha',
                    'description' => 'Catat dokumen yang tersedia, waktu penerbitan, serta legalitas yang masih diproses.',
                    'evidence_title' => 'Sertifikat, nomor legalitas, atau bukti proses pengurusan',
                    'fields' => [
                        ['key' => 'legality_documents', 'label' => 'Daftar sertifikat dan legalitas', 'type' => 'repeater', 'columns' => [
                            ['key' => 'document', 'label' => 'Dokumen', 'type' => 'text'], ['key' => 'availability', 'label' => 'Ketersediaan', 'type' => 'select', 'options' => ['Ada', 'Belum ada', 'Tidak relevan']],
                            ['key' => 'issued_period', 'label' => 'Waktu/status', 'type' => 'select', 'options' => ['Sebelum inkubasi', 'Selama inkubasi', 'Sedang diproses']],
                        ], 'default_rows' => [['document' => 'NIB'], ['document' => 'Sertifikat Halal'], ['document' => 'SPP-IRT/PIRT'], ['document' => 'Izin edar/registrasi BPOM'], ['document' => 'Sertifikat merek/HKI'], ['document' => 'Sertifikat SNI']]],
                        ['key' => 'legality_progress', 'label' => 'Keterangan perubahan atau pembaruan legalitas', 'type' => 'textarea'],
                        ['key' => 'legality_result', 'label' => 'Perkembangan legalitas', 'type' => 'select', 'options' => ['Ada legalitas baru yang terbit', 'Ada legalitas dalam proses', 'Dokumen relevan sudah dimiliki', 'Masih ada kebutuhan yang belum diurus']],
                    ],
                ],
                [
                    'key' => 'product_consistency', 'title' => 'Konsistensi Produk',
                    'description' => 'Periksa SOP, standar bahan, mutu, kemasan, dan dokumen pengelolaan usaha.',
                    'evidence_title' => 'SOP, checklist mutu, foto produksi, produk, kemasan, dan BMC',
                    'fields' => [
                        ['key' => 'evaluated_product', 'label' => 'Produk yang dievaluasi', 'type' => 'text'],
                        ['key' => 'sop_available', 'label' => 'SOP atau alur proses tersedia', 'type' => 'select', 'options' => ['Ada', 'Belum ada']],
                        ['key' => 'sop_application', 'label' => 'Penerapan SOP produksi', 'type' => 'select', 'options' => ['Konsisten', 'Sebagian', 'Belum']],
                        ['key' => 'formula_application', 'label' => 'Penerapan standar bahan, takaran, atau formulasi', 'type' => 'select', 'options' => ['Konsisten', 'Sebagian', 'Belum']],
                        ['key' => 'quality_consistency', 'label' => 'Keseragaman mutu hasil produk', 'type' => 'select', 'options' => ['Konsisten', 'Sebagian', 'Belum']],
                        ['key' => 'packaging_consistency', 'label' => 'Konsistensi penggunaan kemasan dan label', 'type' => 'select', 'options' => ['Konsisten', 'Sebagian', 'Belum']],
                        ['key' => 'bmc_available', 'label' => 'Business Model Canvas tersedia', 'type' => 'select', 'options' => ['Ada', 'Belum ada']],
                        ['key' => 'consistency_result', 'label' => 'Kesimpulan konsistensi produk', 'type' => 'select', 'options' => ['SOP diterapkan dan mutu konsisten', 'SOP tersedia tetapi perlu perbaikan', 'SOP atau standar belum diterapkan', 'Perlu pemeriksaan lebih lanjut']],
                    ],
                ],
                [
                    'key' => 'technology', 'title' => 'Penerapan Teknologi dan Digitalisasi',
                    'description' => 'Catat teknologi yang digunakan, perubahan manfaat, kebutuhan, kendala, dan tindak lanjut.',
                    'evidence_title' => 'Foto mesin/peralatan, aplikasi, marketplace, media sosial, POS, atau catatan pemakaian',
                    'fields' => [
                        ['key' => 'technology_changes', 'label' => 'Perkembangan teknologi', 'type' => 'repeater', 'columns' => [
                            ['key' => 'technology', 'label' => 'Teknologi/aplikasi', 'type' => 'text'], ['key' => 'baseline', 'label' => 'Sebelum inkubasi', 'type' => 'text'], ['key' => 'benefit', 'label' => 'Perubahan/manfaat', 'type' => 'text'],
                        ]],
                        ['key' => 'technology_needs', 'label' => 'Kebutuhan teknologi', 'type' => 'repeater', 'columns' => [
                            ['key' => 'technology', 'label' => 'Teknologi/aplikasi', 'type' => 'text'], ['key' => 'purpose', 'label' => 'Tujuan/manfaat', 'type' => 'text'], ['key' => 'obstacle', 'label' => 'Kendala', 'type' => 'text'], ['key' => 'follow_up', 'label' => 'Tindak lanjut', 'type' => 'text'],
                        ]],
                        ['key' => 'technology_result', 'label' => 'Perkembangan penerapan', 'type' => 'select', 'options' => ['Teknologi baru telah diterapkan', 'Pemanfaatan teknologi semakin luas atau rutin', 'Teknologi tersedia tetapi belum diterapkan', 'Belum terdapat perubahan']],
                        ['key' => 'technology_benefits', 'label' => 'Manfaat yang diperoleh', 'type' => 'multiselect', 'options' => ['Mempercepat produksi', 'Meningkatkan konsistensi mutu atau kemasan', 'Mempermudah pencatatan keuangan', 'Mempermudah pemasaran dan penerimaan pesanan', 'Belum dapat dinilai']],
                    ],
                ],
                [
                    'key' => 'sustainability', 'title' => 'Keberlanjutan Usaha',
                    'description' => 'Nilai kesiapan usaha berlanjut setelah inkubasi dan praktik efisiensi yang sudah diterapkan.',
                    'evidence_title' => 'BMC, rencana tindak lanjut, dan bukti aktivitas usaha',
                    'fields' => [
                        ['key' => 'raw_material_readiness', 'label' => 'Ketersediaan bahan baku dan kelancaran produksi', 'type' => 'select', 'options' => ['Memadai', 'Terkendala', 'Belum dapat dinilai']],
                        ['key' => 'sales_sustainability', 'label' => 'Keberlanjutan penjualan dan pemasaran', 'type' => 'select', 'options' => ['Memadai', 'Terkendala', 'Belum dapat dinilai']],
                        ['key' => 'post_program_readiness', 'label' => 'Kesiapan melanjutkan usaha setelah inkubasi', 'type' => 'select', 'options' => ['Siap', 'Perlu penguatan', 'Belum dapat dinilai']],
                        ['key' => 'sustainable_practice_status', 'label' => 'Penerapan praktik usaha berkelanjutan', 'type' => 'select', 'options' => ['Sudah diterapkan', 'Dalam proses', 'Belum diterapkan']],
                        ['key' => 'sustainable_practices', 'label' => 'Praktik keberlanjutan yang telah dilakukan', 'type' => 'textarea'],
                        ['key' => 'sustainability_result', 'label' => 'Kesimpulan kondisi usaha', 'type' => 'select', 'options' => ['Usaha berjalan dan siap melanjutkan kegiatan', 'Usaha berjalan tetapi masih ada kendala', 'Belum dapat dinilai']],
                    ],
                ],
                [
                    'key' => 'branding', 'title' => 'Branding dan Positioning Produk',
                    'description' => 'Bandingkan identitas merek dan cara produk ditempatkan di pasar.',
                    'evidence_title' => 'Logo, label, kemasan, katalog, konten promosi, dan value proposition',
                    'fields' => [
                        ['key' => 'brand_name', 'label' => 'Nama merek atau produk', 'type' => 'text'],
                        ['key' => 'branding_changes', 'label' => 'Perkembangan branding', 'type' => 'repeater', 'columns' => [
                            ['key' => 'aspect', 'label' => 'Aspek branding', 'type' => 'text'], ['key' => 'change', 'label' => 'Perkembangan dan manfaat', 'type' => 'text'],
                        ], 'default_rows' => [['aspect' => 'Nama merek dan logo'], ['aspect' => 'Kemasan dan label'], ['aspect' => 'Foto produk, katalog, atau materi promosi'], ['aspect' => 'Identitas pada media pemasaran']]],
                        ['key' => 'target_segment', 'label' => 'Sasaran pelanggan atau segmen pasar utama', 'type' => 'textarea'],
                        ['key' => 'product_differentiator', 'label' => 'Keunggulan atau ciri pembeda produk', 'type' => 'textarea'],
                        ['key' => 'desired_image', 'label' => 'Citra produk yang ingin dibangun', 'type' => 'textarea'],
                        ['key' => 'positioning_delivery', 'label' => 'Cara menyampaikan keunggulan produk', 'type' => 'textarea'],
                        ['key' => 'positioning_application', 'label' => 'Penerapan positioning dalam pemasaran', 'type' => 'select', 'options' => ['Sudah diterapkan', 'Sudah ditetapkan tetapi belum konsisten', 'Masih dirumuskan atau disempurnakan']],
                        ['key' => 'branding_result', 'label' => 'Perkembangan branding dan positioning', 'type' => 'select', 'options' => ['Dikembangkan dan diterapkan', 'Sudah dirumuskan tetapi perlu diperkuat', 'Masih dalam proses', 'Belum terdapat perkembangan']],
                    ],
                ],
            ],
        ],
        'social_local' => [
            'title' => 'Dampak Sosial dan Pemanfaatan Sumber Daya Lokal',
            'short_title' => 'Dampak Sosial',
            'description' => 'Evaluasi penyerapan tenaga kerja, pengelolaan SDM, dan penggunaan bahan baku lokal.',
            'default_phase' => 'Pascainkubasi / Monev',
            'accent' => 'amber',
            'sections' => [
                [
                    'key' => 'employment', 'title' => 'Tenaga Kerja dan Pengelolaan SDM',
                    'description' => 'Bandingkan jumlah tenaga kerja dan perkembangan pembagian peran atau keterampilan.',
                    'evidence_title' => 'Data tenaga kerja, jobdesk, pembagian tugas, atau bukti pelatihan',
                    'fields' => [
                        ['key' => 'employees_baseline', 'label' => 'Jumlah tenaga kerja periode awal', 'type' => 'number', 'unit' => 'orang'],
                        ['key' => 'employees_evaluation', 'label' => 'Jumlah tenaga kerja saat evaluasi', 'type' => 'number', 'unit' => 'orang'],
                        ['key' => 'employment_result', 'label' => 'Perkembangan jumlah tenaga kerja', 'type' => 'select', 'options' => ['Bertambah', 'Tetap', 'Berkurang', 'Belum dapat dibandingkan']],
                        ['key' => 'management_development', 'label' => 'Pengembangan pengelolaan SDM', 'type' => 'multiselect', 'options' => ['Penyusunan atau penyempurnaan jobdesk', 'Pembagian peran dan tanggung jawab lebih jelas', 'Perbaikan pembagian pekerjaan harian', 'Peningkatan keterampilan melalui pelatihan', 'Belum terdapat perubahan']],
                        ['key' => 'management_application', 'label' => 'Penerapan pengembangan SDM', 'type' => 'select', 'options' => ['Sudah diterapkan', 'Diterapkan sebagian', 'Masih tahap perencanaan']],
                        ['key' => 'employment_notes', 'label' => 'Hasil, manfaat, kendala, dan tindak lanjut', 'type' => 'textarea'],
                    ],
                ],
                [
                    'key' => 'local_materials', 'title' => 'Pemanfaatan Bahan Baku Lokal',
                    'description' => 'Bandingkan jenis dan nilai pembelian bahan baku serta proporsi bahan lokal.',
                    'evidence_title' => 'Daftar bahan baku, pemasok, asal bahan, atau rekap pembelian',
                    'fields' => [
                        ['key' => 'local_reference', 'label' => 'Wilayah acuan bahan baku lokal', 'type' => 'text'],
                        ['key' => 'material_types_baseline', 'label' => 'Jumlah jenis bahan baku periode awal', 'type' => 'number', 'unit' => 'jenis'],
                        ['key' => 'material_types_evaluation', 'label' => 'Jumlah jenis bahan baku periode evaluasi', 'type' => 'number', 'unit' => 'jenis'],
                        ['key' => 'purchases_baseline', 'label' => 'Total pembelian bahan baku periode awal', 'type' => 'currency'],
                        ['key' => 'purchases_evaluation', 'label' => 'Total pembelian bahan baku periode evaluasi', 'type' => 'currency'],
                        ['key' => 'local_purchases_baseline', 'label' => 'Pembelian bahan baku lokal periode awal', 'type' => 'currency'],
                        ['key' => 'local_purchases_evaluation', 'label' => 'Pembelian bahan baku lokal periode evaluasi', 'type' => 'currency'],
                        ['key' => 'innovation_materials', 'label' => 'Bahan baku untuk produk inovasi', 'type' => 'repeater', 'columns' => [
                            ['key' => 'material', 'label' => 'Bahan baku', 'type' => 'text'], ['key' => 'use', 'label' => 'Penggunaan', 'type' => 'text'], ['key' => 'origin', 'label' => 'Asal', 'type' => 'text'],
                        ]],
                        ['key' => 'local_material_result', 'label' => 'Hasil pemanfaatan bahan baku lokal', 'type' => 'select', 'options' => ['Proporsi meningkat', 'Proporsi dipertahankan', 'Proporsi menurun', 'Belum dapat dinilai']],
                        ['key' => 'local_material_notes', 'label' => 'Kendala, tindak lanjut, dan kesimpulan', 'type' => 'textarea'],
                    ],
                ],
            ],
        ],
        'network' => [
            'title' => 'Kontribusi dan Keberlanjutan Jejaring Usaha',
            'short_title' => 'Keaktifan & Jejaring',
            'description' => 'Evaluasi keaktifan tenant selama program, kolaborasi, dan kontribusi balik kepada jejaring INBIS.',
            'default_phase' => 'Selama Inkubasi / Pascainkubasi',
            'accent' => 'sky',
            'sections' => [
                [
                    'key' => 'activity', 'title' => 'Keaktifan Tenant',
                    'description' => 'Catat keikutsertaan kegiatan, komunikasi, laporan, dan tindak lanjut selama inkubasi dan pascainkubasi.',
                    'evidence_title' => 'Daftar hadir, dokumentasi kegiatan, laporan, atau catatan tindak lanjut',
                    'fields' => [
                        ['key' => 'incubation_activities', 'label' => 'Kegiatan selama inkubasi', 'type' => 'repeater', 'columns' => [
                            ['key' => 'activity', 'label' => 'Kegiatan', 'type' => 'text'], ['key' => 'participation', 'label' => 'Keikutsertaan', 'type' => 'select', 'options' => ['Ya', 'Tidak']], ['key' => 'evidence', 'label' => 'Bukti/keterangan', 'type' => 'text'],
                        ]],
                        ['key' => 'incubation_communication', 'label' => 'Komunikasi selama inkubasi', 'type' => 'select', 'options' => ['Aktif', 'Perlu ditingkatkan', 'Belum dapat dinilai']],
                        ['key' => 'incubation_reporting', 'label' => 'Penyampaian laporan selama inkubasi', 'type' => 'select', 'options' => ['Lengkap', 'Sebagian', 'Belum disampaikan', 'Tidak ada permintaan']],
                        ['key' => 'incubation_follow_up', 'label' => 'Pelaksanaan tindak lanjut selama inkubasi', 'type' => 'select', 'options' => ['Dilaksanakan', 'Sebagian', 'Belum dilaksanakan', 'Tidak ada tindak lanjut']],
                        ['key' => 'post_activities', 'label' => 'Kegiatan selama pascainkubasi', 'type' => 'repeater', 'columns' => [
                            ['key' => 'activity', 'label' => 'Kegiatan', 'type' => 'text'], ['key' => 'participation', 'label' => 'Keikutsertaan', 'type' => 'select', 'options' => ['Ya', 'Tidak']], ['key' => 'evidence', 'label' => 'Bukti/keterangan', 'type' => 'text'],
                        ]],
                        ['key' => 'post_communication', 'label' => 'Komunikasi selama pascainkubasi', 'type' => 'select', 'options' => ['Aktif', 'Perlu ditingkatkan', 'Belum dapat dinilai']],
                        ['key' => 'post_reporting', 'label' => 'Penyampaian laporan pascainkubasi', 'type' => 'select', 'options' => ['Lengkap', 'Sebagian', 'Belum disampaikan', 'Tidak ada permintaan']],
                        ['key' => 'activity_notes', 'label' => 'Keterangan capaian keaktifan', 'type' => 'textarea'],
                    ],
                ],
                [
                    'key' => 'collaboration', 'title' => 'Kolaborasi dan Kontribusi Balik',
                    'description' => 'Catat kolaborasi antartenant, kerja sama dengan mitra, serta kontribusi kepada jejaring INBIS.',
                    'evidence_title' => 'Dokumentasi kolaborasi, sharing, referral, koneksi mitra/pasar, atau testimoni',
                    'fields' => [
                        ['key' => 'tenant_collaborations', 'label' => 'Kolaborasi antartenant', 'type' => 'repeater', 'columns' => [
                            ['key' => 'partner', 'label' => 'Tenant terlibat', 'type' => 'text'], ['key' => 'form', 'label' => 'Bentuk kolaborasi', 'type' => 'text'], ['key' => 'result', 'label' => 'Status dan hasil', 'type' => 'text'],
                        ]],
                        ['key' => 'external_collaborations', 'label' => 'Kolaborasi dengan mitra di luar INBIS', 'type' => 'repeater', 'columns' => [
                            ['key' => 'partner', 'label' => 'Mitra/pihak', 'type' => 'text'], ['key' => 'form', 'label' => 'Bentuk kolaborasi', 'type' => 'text'], ['key' => 'result', 'label' => 'Status dan hasil', 'type' => 'text'],
                        ]],
                        ['key' => 'network_contributions', 'label' => 'Kontribusi balik kepada jejaring INBIS', 'type' => 'repeater', 'columns' => [
                            ['key' => 'contribution', 'label' => 'Kontribusi', 'type' => 'text'], ['key' => 'beneficiary', 'label' => 'Penerima manfaat', 'type' => 'text'], ['key' => 'result', 'label' => 'Hasil/keterangan', 'type' => 'text'],
                        ]],
                        ['key' => 'tenant_collaboration_result', 'label' => 'Capaian kolaborasi antartenant', 'type' => 'select', 'options' => ['Dilaksanakan dan memberikan manfaat', 'Masih tahap penjajakan atau proses', 'Belum terdapat kolaborasi']],
                        ['key' => 'external_collaboration_result', 'label' => 'Capaian kolaborasi eksternal', 'type' => 'select', 'options' => ['Kerja sama telah dilaksanakan', 'Masih tahap penjajakan atau proses', 'Belum terdapat kerja sama']],
                        ['key' => 'contribution_result', 'label' => 'Capaian kontribusi balik', 'type' => 'select', 'options' => ['Telah memberikan kontribusi', 'Masih dalam perencanaan atau proses', 'Belum terdapat kontribusi']],
                    ],
                ],
            ],
        ],
    ],
];
