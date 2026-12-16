from copy import deepcopy
from datetime import datetime
from pathlib import Path

from docx import Document
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.table import Table


ROOT = Path(r"C:\Users\ASUS\Downloads\dokumen inbis")
DEV_SOURCE = ROOT / "INBIS-DEV-001_Panduan_Pengembangan_Lanjutan_v1_2.docx"
DEV_OUTPUT = ROOT / "INBIS-DEV-001_Panduan_Pengembangan_Lanjutan_v1_3.docx"
DEP_SOURCE = ROOT / "INBIS-DEP-001_Panduan_Instalasi_dan_Deployment_v1_2.docx"
DEP_OUTPUT = ROOT / "INBIS-DEP-001_Panduan_Instalasi_dan_Deployment_v1_3.docx"


def set_cell_text(cell, text):
    paragraph = cell.paragraphs[0]
    run = paragraph.runs[0] if paragraph.runs else paragraph.add_run()
    run.text = str(text)
    for extra in paragraph.runs[1:]:
        extra.text = ""
    for extra_paragraph in cell.paragraphs[1:]:
        for extra_run in extra_paragraph.runs:
            extra_run.text = ""


def set_row_text(row, values):
    for cell, value in zip(row.cells, values):
        set_cell_text(cell, value)


def append_cloned_row(table, source_row, values):
    table._tbl.append(deepcopy(source_row._tr))
    set_row_text(table.rows[-1], values)


def add_table_from_prototype(document, prototype_xml, rows):
    table_xml = deepcopy(prototype_xml)
    template_rows = table_xml.findall(qn("w:tr"))
    header = deepcopy(template_rows[0])
    data = deepcopy(template_rows[1])
    for row in template_rows:
        table_xml.remove(row)
    table_xml.append(header)
    for _ in rows[1:]:
        table_xml.append(deepcopy(data))
    placeholder = document.add_table(rows=1, cols=len(rows[0]))
    placeholder._tbl.addnext(table_xml)
    placeholder._element.getparent().remove(placeholder._element)
    table = Table(table_xml, document)
    for row, values in zip(table.rows, rows):
        set_row_text(row, values)
    return table


def prototype_by_columns(document, count):
    for table in document.tables[3:]:
        if len(table.columns) == count and len(table.rows) >= 2:
            return deepcopy(table._tbl)
    raise RuntimeError(f"Prototipe tabel {count} kolom tidak ditemukan")


def add_paragraph(document, text, style):
    paragraph = document.add_paragraph(style=style)
    paragraph.add_run(text)
    return paragraph


def add_list_item(document, text, prototype, num_id):
    paragraph_xml = deepcopy(prototype)
    num = paragraph_xml.find("./w:pPr/w:numPr/w:numId", paragraph_xml.nsmap)
    num.set(qn("w:val"), str(num_id))
    for text_node in paragraph_xml.xpath(".//w:t"):
        text_node.text = ""
    runs = paragraph_xml.xpath(".//w:r")
    text_nodes = runs[0].xpath(".//w:t") if runs else []
    if text_nodes:
        text_nodes[0].text = text
    else:
        node = OxmlElement("w:t")
        node.text = text
        runs[0].append(node)
    document._body._element.insert(-1, paragraph_xml)


def find_list_prototype(document):
    for paragraph in document.paragraphs:
        if paragraph._p.find("./w:pPr/w:numPr", paragraph._p.nsmap) is not None:
            return deepcopy(paragraph._p)
    raise RuntimeError("Prototipe daftar tidak ditemukan")


def find_num_id(document, number_format):
    numbering = document.part.numbering_part.element
    formats = {}
    for abstract in numbering.findall(qn("w:abstractNum")):
        level = abstract.find(qn("w:lvl"))
        formats[abstract.get(qn("w:abstractNumId"))] = level.find(qn("w:numFmt")).get(qn("w:val"))
    for number in numbering.findall(qn("w:num")):
        abstract_id = number.find(qn("w:abstractNumId")).get(qn("w:val"))
        if formats.get(abstract_id) == number_format:
            return int(number.get(qn("w:numId")))
    raise RuntimeError(f"Numbering {number_format} tidak ditemukan")


def restarted_numbering(document, source_num_id, start=1):
    numbering = document.part.numbering_part.element
    source = next(node for node in numbering.findall(qn("w:num")) if node.get(qn("w:numId")) == str(source_num_id))
    abstract_id = source.find(qn("w:abstractNumId")).get(qn("w:val"))
    next_num_id = max(int(node.get(qn("w:numId"))) for node in numbering.findall(qn("w:num"))) + 1
    new_num = OxmlElement("w:num")
    new_num.set(qn("w:numId"), str(next_num_id))
    abstract = OxmlElement("w:abstractNumId")
    abstract.set(qn("w:val"), abstract_id)
    new_num.append(abstract)
    override = OxmlElement("w:lvlOverride")
    override.set(qn("w:ilvl"), "0")
    start_override = OxmlElement("w:startOverride")
    start_override.set(qn("w:val"), str(start))
    override.append(start_override)
    new_num.append(override)
    numbering.append(new_num)
    return next_num_id


def prepare_document(source, output, title, subject, revision_text):
    doc = Document(source)
    heading_1_style = doc.paragraphs[7].style
    heading_2_style = next(
        paragraph.style
        for paragraph in doc.paragraphs
        if paragraph.text.strip() in {"Known Issues", "Jika Token atau Akun Bermasalah"}
    )
    normal_style = doc.paragraphs[8].style
    list_prototype = find_list_prototype(doc)
    two_column_prototype = prototype_by_columns(doc, 2)
    three_column_prototype = prototype_by_columns(doc, 3)
    doc.core_properties.title = title
    doc.core_properties.subject = subject
    doc.core_properties.modified = datetime(2026, 12, 16)
    metadata = doc.tables[0]
    set_cell_text(metadata.cell(1, 1), "1.3")
    set_cell_text(metadata.cell(2, 1), "Draft terkendali untuk review")
    set_cell_text(metadata.cell(3, 1), "16 Desember 2026")
    append_cloned_row(doc.tables[1], doc.tables[1].rows[-1], ["1.3", "16 Des 2026", revision_text, "[Nama penyusun]"])
    for section in doc.sections:
        for paragraph in section.footer.paragraphs:
            for run in paragraph.runs:
                if "v1.2" in run.text:
                    run.text = run.text.replace("v1.2", "v1.3")
    body = doc._body._element
    last_kept = doc.tables[2]._tbl
    remove = False
    for element in list(body):
        if remove and element.tag != qn("w:sectPr"):
            body.remove(element)
        if element is last_kept:
            remove = True
    return {
        "doc": doc,
        "output": output,
        "normal": normal_style,
        "h1": heading_1_style,
        "h2": heading_2_style,
        "list": list_prototype,
        "decimal": find_num_id(doc, "decimal"),
        "bullet": find_num_id(doc, "bullet"),
        "t2": two_column_prototype,
        "t3": three_column_prototype,
    }


def paragraph(ctx, text, style=None):
    return add_paragraph(ctx["doc"], text, style or ctx["normal"])


def heading(ctx, text, level=1):
    return add_paragraph(ctx["doc"], text, ctx["h1"] if level == 1 else ctx["h2"])


def bullets(ctx, items):
    for item in items:
        add_list_item(ctx["doc"], item, ctx["list"], ctx["bullet"])


def numbers(ctx, items):
    num_id = restarted_numbering(ctx["doc"], ctx["decimal"])
    for item in items:
        add_list_item(ctx["doc"], item, ctx["list"], num_id)


def table(ctx, rows):
    proto = ctx["t2"] if len(rows[0]) == 2 else ctx["t3"]
    return add_table_from_prototype(ctx["doc"], proto, rows)


def sanitize_replacement_chars(document):
    paragraphs = list(document.paragraphs)
    for table_item in document.tables:
        for row in table_item.rows:
            for cell in row.cells:
                paragraphs.extend(cell.paragraphs)
    for paragraph_item in paragraphs:
        for run in paragraph_item.runs:
            if "�" in run.text:
                run.text = run.text.replace("�", "–")


def build_developer_guide():
    ctx = prepare_document(
        DEV_SOURCE,
        DEV_OUTPUT,
        "Panduan Pengembangan Lanjutan INBIS BDI Medan",
        "Aturan pengembangan, pengujian, dan keputusan teknis sistem INBIS",
        "Menyelaraskan baseline commit ed0ba2b: profil tenant terbaru, penghapusan fitur evaluasi lama, kendali fase tenant, pelaporan Pasca-Inkubasi, scheduler, pengujian, dan catatan keputusan teknis.",
    )

    heading(ctx, "1. Tujuan dan Baseline")
    paragraph(ctx, "Panduan ini membantu pengembang berikutnya mengubah sistem tanpa merusak aturan bisnis yang telah disepakati. Baca dokumen ini bersama INBIS-TEC-001 v1.3 untuk arsitektur dan data, INBIS-DEP-001 v1.3 untuk operasi, INBIS-USR-001 v1.3 untuk perilaku antarmuka, serta INBIS-TST-001 v1.2 untuk test case manual.")
    paragraph(ctx, "Baseline yang diperiksa adalah branch main pada commit ed0ba2b tanggal 16 Desember 2026. Pada baseline ini, php artisan test --compact menghasilkan 98 test lulus dengan 904 assertion, dan npm run build berhasil. Dokumen tetap berstatus draft terkendali karena hosting, akun Google resmi, serta UAT produksi belum ditetapkan.")
    table(ctx, [
        ["Komponen", "Baseline"],
        ["Backend", "Laravel 12, PHP 8.2 atau lebih baru, Inertia 2"],
        ["Frontend", "Vue 3, Tailwind CSS, Vite 7"],
        ["Database", "MySQL"],
        ["Integrasi", "Google OAuth, Google Drive, API wilayah"],
        ["Commit acuan", "ed0ba2b, 16 Desember 2026"],
        ["Verifikasi", "98 test lulus, 904 assertion; build frontend berhasil"],
    ])

    heading(ctx, "2. Urutan Belajar yang Disarankan")
    numbers(ctx, [
        "Jalankan instalasi lokal sesuai INBIS-DEP-001 v1.3 dan pastikan migrasi, scheduler, test, serta build berhasil.",
        "Baca routes/web.php dan routes/console.php untuk memahami area aplikasi, middleware role, serta tugas terjadwal.",
        "Ikuti route ke controller, Form Request, model, support class, dan halaman Inertia yang terkait.",
        "Periksa migrasi dan relasi model sebelum mengubah status, constraint unik, atau foreign key.",
        "Baca tests/Feature sebagai kontrak perilaku; jalankan alur dengan data dummy sebelum dan sesudah perubahan.",
        "Bandingkan hasil antarmuka dengan panduan pengguna dan test case manual, termasuk tampilan desktop serta seluler.",
    ])

    heading(ctx, "3. Pedoman Struktur Kode")
    table(ctx, [
        ["Lokasi", "Pedoman"],
        ["routes/web.php", "Gunakan middleware auth dan role. Pertahankan nama route yang dipakai Ziggy pada halaman Vue."],
        ["routes/console.php", "Daftarkan tugas periodik yang idempoten, bernama, dan memakai withoutOverlapping."],
        ["app/Http/Controllers", "Koordinasikan validasi, transaksi, model, dan respons Inertia. Jangan menaruh keputusan akses hanya di frontend."],
        ["app/Http/Requests", "Pindahkan validasi kompleks atau berulang ke Form Request ketika controller mulai padat."],
        ["app/Models", "Definisikan relasi, cast, konstanta status, dan helper domain kecil seperti isEditable."],
        ["app/Policies dan middleware", "Lindungi akses objek dan role; tetap verifikasi kepemilikan tenant atau program pada server."],
        ["app/Support", "Letakkan aturan lintas-controller seperti sinkronisasi tahap, transisi tenant, parser Word, progres belajar, dan struktur Drive."],
        ["resources/js/Pages", "Gunakan props server sebagai sumber kebenaran. Komponen hanya membantu interaksi dan tidak menggantikan validasi server."],
        ["database/migrations", "Tambahkan migrasi baru; jangan mengedit migrasi yang mungkin sudah dijalankan pada lingkungan lain."],
        ["tests/Feature", "Uji perilaku pengguna, otorisasi, validasi, transaksi, status, scheduler, dan regresi fitur yang dihapus."],
    ])

    heading(ctx, "4. Aturan Bisnis yang Harus Dipertahankan")
    heading(ctx, "4.1 Program, Seleksi, dan Tenant", 2)
    bullets(ctx, [
        "Role aktif hanya super_admin, user, dan tenant. Peserta tetap ber-role user sampai keputusan akhir diterima.",
        "Urutan seleksi adalah kelengkapan berkas, wawancara, validasi lapangan, lalu penetapan tenant. Validasi lapangan dikoordinasikan melalui telepon atau WhatsApp; sistem hanya menyimpan hasil dan catatan.",
        "Program dan peserta memiliki tahap terpisah. Program bergerak dari Pra-Kewirausahaan ke Pra-Inkubasi dan Masa-Inkubasi melalui ProgramStageSynchronizer, sedangkan tahap tenant tersimpan pada tenant.",
        "Penerimaan akhir membuat tenant, mengubah role akun, menetapkan Masa-Inkubasi, dan mencegah tenant ganda dalam satu transaksi.",
        "Data awal seleksi tetap menjadi referensi terkunci. Perubahan Profil Usaha mencatat kondisi terbaru dan tidak menimpa pendaftaran asal.",
    ])
    heading(ctx, "4.2 Pembelajaran Masa-Inkubasi", 2)
    bullets(ctx, [
        "Konten aktif memakai tepat tiga klasikal. Setiap materi memiliki satu bank soal; nama bank mengikuti materi.",
        "Pre-test dan post-test mengambil soal acak dari bank materi yang sama sesuai jumlah pada pengaturan tes.",
        "Pre-test membuka video pertama. Video dibuka berurutan dan harus ditandai selesai; post-test tampil setelah video terakhir.",
        "Materi berikutnya terbuka hanya setelah post-test lulus. Status tes hanya aktif atau nonaktif; tes nonaktif tetap terlihat tetapi tidak dapat dimulai.",
    ])
    heading(ctx, "4.3 Pasca-Inkubasi", 2)
    bullets(ctx, [
        "Perpindahan tenant dari Masa-Inkubasi ke Pasca-Inkubasi adalah keputusan Super Admin, bukan akibat otomatis selesainya materi. Keputusan menyimpan tanggal efektif, admin, catatan, dan riwayat status.",
        "TenantStageTransitionManager menerapkan keputusan yang jatuh tempo. Scheduler berjalan setiap menit; middleware tenant dan halaman admin menjadi fallback saat ada request.",
        "Masa pelaporan tenant adalah dua tahun sejak tanggal transisi diterapkan. Periode di luar jendela tenant tidak dapat diisi.",
        "Admin membuat periode program dengan pola 1, 3, 6, 12 bulan, atau interval khusus. Rentang pada program yang sama tidak boleh bertumpuk.",
        "Laporan memiliki status draft, submitted, revision_required, dan verified. Hanya draft atau revision_required yang dapat diedit; grafik hanya memakai laporan verified.",
        "Indikator inti adalah omzet, jumlah produksi, satuan produksi, jumlah terjual, dan tenaga kerja. Pencapaian, kendala, kebutuhan pendampingan, serta catatan tambahan bersifat pelengkap.",
        "Monitoring Rutin dan Evaluasi Formal lama sudah dihapus dari route, controller, model, tampilan, dan tabel melalui migrasi 2026_12_15_000001.",
    ])

    heading(ctx, "5. Kontrak Implementasi Penting")
    heading(ctx, "5.1 Sinkronisasi dan Scheduler", 2)
    table(ctx, [
        ["Proses", "Kontrak"],
        ["ProgramStageSynchronizer", "Menutup jadwal yang lewat dan menyelaraskan tahap program. Harus aman dipanggil berulang."],
        ["TenantStageTransitionManager", "Mengunci tenant dan transisi, membatalkan jadwal aktif lama, serta menerapkan transisi jatuh tempo dalam transaksi."],
        ["Scheduler Laravel", "Menjalankan kedua proses setiap menit dengan withoutOverlapping. Produksi wajib memanggil schedule:run tiap menit."],
        ["Fallback request", "Admin Pasca-Inkubasi dan middleware tenant memanggil applyDue agar akses tidak menunggu scheduler, tetapi fallback bukan pengganti scheduler produksi."],
    ])
    heading(ctx, "5.2 Google Drive dan Berkas", 2)
    bullets(ctx, [
        "Gunakan disk google dan DriveDirectory; jangan memanggil API Drive langsung dari komponen Vue.",
        "Database dan Drive tidak memiliki transaksi atomik bersama. Tangani kegagalan dengan kompensasi, logging, dan test untuk file berhasil tetapi transaksi gagal maupun penghapusan file gagal.",
        "Video materi memakai tautan satu file yang dapat dipratinjau, bukan tautan folder. Uji izin berbagi dengan akun tenant.",
        "Jangan memasukkan client secret, refresh token, data peserta, atau tautan privat ke fixture, log, screenshot, maupun commit.",
    ])
    heading(ctx, "5.3 Kontrak Data Laporan", 2)
    table(ctx, [
        ["Objek", "Batas utama", "Catatan"],
        ["tenant_stage_transitions", "Satu jadwal aktif per tenant melalui logika transaksi", "Status scheduled, applied, atau cancelled; simpan pelaku dan waktu keputusan."],
        ["post_incubation_periods", "Nama unik per program; rentang tidak bertumpuk", "due_on tidak boleh sebelum ends_on; is_active mengatur akses pengisian."],
        ["post_incubation_reports", "Satu laporan per tenant per periode", "Indikator inti wajib sebelum submit dan verify."],
        ["Grafik", "Hanya laporan verified", "Urutkan dengan ends_on. Perbandingan produksi bermakna hanya bila satuan konsisten."],
    ])

    change_heading = heading(ctx, "6. Menambah atau Mengubah Fitur")
    change_heading.paragraph_format.page_break_before = True
    numbers(ctx, [
        "Tulis aturan bisnis, pemilik keputusan, serta dampak kepada user, tenant, dan Super Admin.",
        "Petakan route, middleware, controller, model, support class, migrasi, halaman Vue, scheduler, dan test yang terdampak.",
        "Buat migrasi baru. Untuk penghapusan tabel atau kolom, siapkan backup, keputusan retensi, dan rollback yang realistis.",
        "Implementasikan validasi dan otorisasi server terlebih dahulu; frontend hanya memperjelas pengalaman pengguna.",
        "Gunakan transaksi dan lockForUpdate untuk perubahan status yang berpotensi diproses bersamaan.",
        "Tambahkan test untuk alur berhasil, akses ditolak, validasi gagal, duplikasi, batas tanggal, rollback, dan status yang tidak sah.",
        "Jalankan php artisan test --compact, npm run build, serta smoke test desktop dan seluler.",
        "Perbarui TEC, DEV, DEP, USR, dan TST bila kontrak sistem atau prosedur berubah.",
    ])

    heading(ctx, "7. Pengujian dan Gerbang Rilis")
    table(ctx, [
        ["Jenis", "Cakupan", "Perintah atau bukti"],
        ["Feature test", "Route, role, seleksi, pembelajaran, profil, transisi fase, periode, status laporan, dan grafik", "php artisan test --compact; baseline 98 test, 904 assertion"],
        ["Build frontend", "Import, sintaks Vue, Tailwind, bundling, dan komponen grafik", "npm run build; berhasil 16 Desember 2026"],
        ["Scheduler", "Sinkronisasi tahap program dan transisi tenant jatuh tempo", "php artisan schedule:list dan pemanggilan schedule:run"],
        ["Smoke test", "Login, pendaftaran, seleksi, tenant, profil, dokumen, materi, pre/post-test, serta laporan Pasca-Inkubasi", "Browser pada lingkungan target"],
        ["UAT", "Alur manual sampai tenant, lalu fase, laporan, revisi, verifikasi, dan grafik", "INBIS-TST-001; tambah skenario Pasca-Inkubasi"],
        ["Keamanan", "IDOR, role, unggah, impor Word, timer, percobaan, data laporan, debug, rahasia, dan log", "Test otomatis dan pemeriksaan manual"],
    ])

    heading(ctx, "8. Git dan Review")
    bullets(ctx, [
        "Gunakan branch terpisah dan commit perubahan yang berhubungan secara logis.",
        "Jangan commit .env, dump database, storage privat, vendor, node_modules, token, password, atau data peserta.",
        "Tinjau git diff dan status sebelum commit. Abaikan perubahan lokal yang tidak terkait pekerjaan.",
        "Catatan review mencantumkan migrasi, perubahan scheduler, dampak data, hasil test dan build, screenshot UI, serta rencana rollback.",
        "Migrasi yang menghapus tabel lama harus disebutkan secara eksplisit dan tidak boleh dijalankan tanpa backup pada database yang pernah dipakai.",
    ])

    heading(ctx, "9. Rencana Onboarding Penerus")
    table(ctx, [
        ["Waktu", "Target"],
        ["Hari 1", "Menjalankan sistem lokal, membaca dokumen v1.3, dan mengikuti alur program serta peserta."],
        ["Hari 2", "Menjalankan migrasi, seeder, 98 test, build frontend, dan memeriksa scheduler."],
        ["Hari 3", "Mengikuti pendaftaran sampai penetapan tenant dan memahami sinkronisasi tahap program."],
        ["Hari 4", "Memahami profil, Drive, Klasikal 1 sampai 3, bank soal, tes, dan progres video."],
        ["Hari 5", "Menguji transisi Pasca-Inkubasi, periode, laporan, revisi, verifikasi, grafik, lalu menyelesaikan satu issue kecil beserta dokumentasinya."],
    ])

    heading(ctx, "10. Known Issues dan Catatan Keputusan")
    heading(ctx, "10.1 Known Issues", 2)
    table(ctx, [
        ["No", "Masalah", "Dampak"],
        ["1", "Akun Google resmi untuk OAuth, Drive, dan video belum diverifikasi sebagai konfigurasi produksi.", "Login, unggah, unduh, atau video dapat gagal setelah pindah lingkungan. Status: terbuka, tinggi."],
        ["2", "UAT Pasca-Inkubasi belum dicatat lengkap pada dokumen test case manual.", "Alur fase, periode dua tahun, revisi, verifikasi, dan grafik belum memiliki bukti UAT formal. Status: terbuka, tinggi."],
        ["3", "app.yaml belum mendeklarasikan proses scheduler setiap menit.", "Transisi dan sinkronisasi dapat terlambat bila hosting tidak menyediakan cron terpisah. Status: terbuka, tinggi."],
        ["4", "Penyelesaian video bergantung pada tenant memilih Tandai video selesai.", "Sistem tidak membuktikan durasi video benar-benar ditonton. Status: keterbatasan diterima."],
        ["5", "Konsistensi satuan produksi antarperiode belum dipaksakan server.", "Grafik produksi dapat menyesatkan bila tenant mengganti kg menjadi unit lain. Status: perlu keputusan produk."],
        ["6", "README repositori masih berupa README bawaan Laravel.", "Penerus harus mengandalkan dokumen eksternal untuk memulai. Status: terbuka, sedang."],
    ])
    heading(ctx, "10.2 Catatan Keputusan Teknis", 2)
    table(ctx, [
        ["No", "Keputusan", "Alasan"],
        ["1", "Tahap program dan peserta dihitung terpisah.", "Program mengikuti jadwal dan penyelesaian seleksi; peserta mengikuti hasilnya sendiri."],
        ["2", "Validasi lapangan dikoordinasikan di luar sistem.", "Sistem hanya perlu menyimpan keputusan dan catatan hasil."],
        ["3", "Pembelajaran memakai tiga klasikal, satu bank per materi, dan urutan terkunci.", "Mencegah soal bercampur serta tenant melompati pembelajaran."],
        ["4", "Monitoring Rutin dan Evaluasi Formal lama dihapus.", "Keduanya tidak sesuai alur final; Pasca-Inkubasi memakai model laporan baru."],
        ["5", "Super Admin mengendalikan transisi tenant dengan tanggal efektif.", "Keputusan program tetap berada pada pengelola dan mudah diuji tanpa mengandalkan kelulusan materi."],
        ["6", "Masa Pasca-Inkubasi dua tahun dan periode dibuat berulang per program.", "Tenant mengirim data berkala yang dapat dibandingkan antarperiode."],
        ["7", "Grafik hanya memakai laporan terverifikasi.", "Data yang belum diperiksa tidak boleh dianggap sebagai hasil perkembangan resmi."],
        ["8", "Data awal seleksi dipertahankan terpisah dari Profil Usaha.", "Riwayat keputusan tetap dapat diaudit ketika kondisi usaha berubah."],
    ])

    sanitize_replacement_chars(ctx["doc"])
    ctx["output"].parent.mkdir(parents=True, exist_ok=True)
    ctx["doc"].save(ctx["output"])
    return ctx["output"]


def build_deployment_guide():
    ctx = prepare_document(
        DEP_SOURCE,
        DEP_OUTPUT,
        "Panduan Instalasi dan Deployment INBIS BDI Medan",
        "Instalasi lokal, upgrade, deployment, scheduler, backup, dan pemulihan sistem INBIS",
        "Memperbarui baseline commit ed0ba2b, migrasi penghapusan fitur lama, profil tenant, transisi fase, pelaporan Pasca-Inkubasi, kebutuhan scheduler, smoke test, backup, dan checklist produksi.",
    )

    heading(ctx, "1. Tujuan, Ruang Lingkup, dan Baseline")
    paragraph(ctx, "Dokumen ini menjelaskan instalasi lokal, konfigurasi layanan, upgrade database, deployment produksi, scheduler, backup, pemulihan, dan pemeliharaan. Penjelasan arsitektur ada di INBIS-TEC-001 v1.3; aturan perubahan kode ada di INBIS-DEV-001 v1.3; penggunaan antarmuka ada di INBIS-USR-001 v1.3.")
    paragraph(ctx, "Baseline yang diverifikasi adalah branch main pada commit ed0ba2b tanggal 16 Desember 2026. Pengujian menghasilkan 98 test lulus dengan 904 assertion dan build frontend berhasil. Sistem belum dinyatakan siap produksi karena hosting, domain, akun Google resmi, cron scheduler, backup/restore, dan UAT belum diputuskan serta diuji pada lingkungan target.")

    heading(ctx, "2. Prasyarat")
    table(ctx, [
        ["Kebutuhan", "Minimum atau catatan"],
        ["PHP", "8.2 atau lebih baru, beserta ekstensi yang diminta Composer dan driver MySQL"],
        ["Composer", "Versi 2"],
        ["Node.js dan npm", "Versi LTS yang kompatibel dengan Vite 7"],
        ["Database", "MySQL; buat database dan akun khusus aplikasi"],
        ["Google", "OAuth Web application, Drive API, akun organisasi, folder akar, dan refresh token offline"],
        ["Scheduler", "Kemampuan menjalankan php artisan schedule:run setiap menit pada produksi"],
        ["Akses", "Git, terminal, secret manager hosting, dan hak mengelola domain/HTTPS bila produksi"],
    ])

    heading(ctx, "3. Instalasi Lokal")
    numbers(ctx, [
        "Clone repositori dan masuk ke direktori proyek.",
        "Salin .env.example menjadi .env. Jangan mengunggah .env ke repositori.",
        "Jalankan composer install dan php artisan key:generate.",
        "Buat database MySQL, isi DB_* pada .env, lalu jalankan php artisan migrate.",
        "Untuk data pengembangan, jalankan php artisan db:seed. Jangan memakai seeder pada data produksi.",
        "Jalankan npm install lalu npm run build, atau npm run dev selama pengembangan.",
        "Jalankan composer run dev untuk server, queue listener, dan Vite sekaligus; alternatif sederhana adalah php artisan serve.",
        "Pada terminal lain jalankan php artisan schedule:work agar sinkronisasi tahap dan transisi terjadwal dapat diuji lokal.",
        "Buka http://127.0.0.1:8000, lalu jalankan smoke test singkat dan php artisan test --compact.",
    ])

    heading(ctx, "4. Konfigurasi Environment")
    paragraph(ctx, "Simpan nilai rahasia hanya pada .env lokal atau secret manager hosting. Setelah mengubah environment, jalankan php artisan optimize:clear sebelum menguji ulang.")
    table(ctx, [
        ["Kelompok", "Variabel utama", "Catatan"],
        ["Aplikasi", "APP_ENV, APP_KEY, APP_DEBUG, APP_URL", "Produksi memakai APP_ENV=production, APP_DEBUG=false, dan URL HTTPS."],
        ["Database", "DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD", "Gunakan akun dengan hak minimum dan koneksi privat bila tersedia."],
        ["Session, cache, queue", "SESSION_DRIVER, CACHE_STORE, QUEUE_CONNECTION", "Baseline memakai database; pastikan tabel hasil migrasi tersedia."],
        ["Google OAuth", "GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET", "Redirect URI harus sama persis dengan APP_URL/auth-google-callback."],
        ["Google Drive", "FILESYSTEM_CLOUD, GOOGLE_DRIVE_REFRESH_TOKEN, GOOGLE_DRIVE_FOLDER", "Akun harus memiliki akses ke folder akar."],
        ["API wilayah", "WILAYAH_API_URL", "Uji respons dan rencanakan penanganan bila layanan tidak tersedia."],
        ["Email", "MAIL_*", "Diperlukan bila reset password dan notifikasi email akan dipakai."],
    ])

    heading(ctx, "5. Google OAuth dan Google Drive")
    numbers(ctx, [
        "Gunakan OAuth client bertipe Web application pada proyek Google Cloud milik organisasi.",
        "Tetapkan origin bila diperlukan dan redirect URI APP_URL/auth-google-callback. Perbedaan protokol, domain, port, atau path menyebabkan callback gagal.",
        "Aktifkan Google Drive API. Berikan akun resmi akses ke folder akar dan buat refresh token dengan akses offline.",
        "Simpan client ID, client secret, refresh token, dan ID folder di secret manager hosting; jangan menaruhnya di GitHub atau dokumen.",
        "Jalankan php artisan inkubis:sync-drive-structure setelah koneksi berhasil. Perintah membuat folder yang belum ada tanpa memindahkan berkas lama.",
        "Uji unggah, unduh, hapus, pratinjau, dan izin video dengan akun Super Admin serta tenant. Video harus berupa tautan satu file Drive.",
    ])
    paragraph(ctx, "Consent screen berstatus Testing dapat membuat token berumur pendek. Pindahkan konfigurasi ke Production hanya setelah kebijakan organisasi dan daftar pengguna disetujui.")

    heading(ctx, "6. Upgrade Database dari Versi Sebelumnya")
    paragraph(ctx, "Upgrade tanggal 15–16 Desember 2026 memuat migrasi yang menghapus tabel Monitoring Rutin dan Evaluasi Formal lama, menghubungkan profil tenant ke pendaftaran asal, membuat tabel laporan Pasca-Inkubasi, serta membuat riwayat transisi tahap tenant. Migrasi penghapusan bersifat destruktif terhadap data pada tabel lama.")
    numbers(ctx, [
        "Aktifkan maintenance mode dan hentikan proses tulis bila database sudah pernah dipakai.",
        "Buat backup database lengkap dan verifikasi bahwa file dapat dibaca. Ekspor data tabel lama secara terpisah bila masih memiliki nilai arsip.",
        "Jalankan php artisan migrate:status dan tinjau migrasi 2026_12_15_000001 sampai 2026_12_16_000001.",
        "Jalankan migrasi pada salinan database atau staging terlebih dahulu, lalu php artisan test --compact dan smoke test.",
        "Pada produksi, jalankan php artisan migrate --force --no-interaction hanya setelah backup dan rencana rollback tersedia.",
        "Jalankan php artisan optimize:clear lalu php artisan optimize setelah konfigurasi dipastikan benar.",
    ])
    table(ctx, [
        ["Migrasi", "Dampak"],
        ["2026_12_15_000001", "Menghapus tabel progress reporting dan formal evaluation lama."],
        ["2026_12_15_000002", "Menghubungkan profil tenant dengan pendaftaran sumber untuk referensi data seleksi."],
        ["2026_12_15_000003", "Membuat post_incubation_periods dan post_incubation_reports."],
        ["2026_12_16_000001", "Membuat tenant_stage_transitions untuk keputusan fase berjadwal."],
    ])

    heading(ctx, "7. Perintah yang Sering Dipakai")
    table(ctx, [
        ["Perintah", "Kegunaan"],
        ["composer run dev", "Menjalankan server, queue listener, dan Vite untuk pengembangan."],
        ["php artisan test --compact", "Menjalankan pengujian otomatis; baseline 98 test dan 904 assertion."],
        ["npm run build", "Membuat aset produksi; berhasil pada baseline 16 Desember 2026."],
        ["php artisan migrate:status", "Melihat migrasi yang sudah dan belum dijalankan."],
        ["php artisan schedule:list", "Memastikan sinkronisasi program dan transisi tenant terdaftar."],
        ["php artisan schedule:work", "Menjalankan scheduler di lingkungan lokal."],
        ["php artisan optimize:clear", "Membersihkan cache konfigurasi, route, view, dan aplikasi."],
        ["php artisan optimize", "Membangun cache produksi setelah konfigurasi stabil."],
        ["php artisan inkubis:sync-drive-structure", "Membuat struktur folder Drive yang belum tersedia."],
        ["php artisan down dan php artisan up", "Mengaktifkan dan menonaktifkan maintenance mode."],
    ])

    heading(ctx, "8. Deployment Produksi")
    paragraph(ctx, "Repositori memuat app.yaml untuk Wasmer dengan MySQL, APP_DEBUG=false, dan migrasi pre-deployment. Konfigurasi ini belum mendeklarasikan proses scheduler, domain, backup, atau pengelolaan secret secara lengkap; keberadaannya bukan bukti bahwa sistem siap produksi.")
    numbers(ctx, [
        "Tetapkan commit rilis dan catat hasil review. Pastikan working tree bersih dari .env, dump, atau data privat.",
        "Backup database, media lokal privat, dan inventaris Drive. Untuk upgrade, tinjau bagian 6 sebelum migrasi.",
        "Isi secret produksi, APP_URL HTTPS, database, Google OAuth/Drive, email, session, cache, dan queue.",
        "Jalankan composer install --no-dev --optimize-autoloader dan npm ci lalu npm run build, atau proses build ekuivalen dari penyedia.",
        "Jalankan php artisan migrate --force --no-interaction setelah backup terverifikasi.",
        "Pastikan storage dan bootstrap/cache dapat ditulis oleh proses aplikasi, lalu jalankan php artisan optimize.",
        "Konfigurasikan cron untuk php artisan schedule:run setiap menit. Tambahkan worker queue bila proses berbasis queue digunakan.",
        "Jalankan pemeriksaan pascadeploy pada bagian 10 sebelum membuka layanan bagi pengguna.",
        "Catat commit, waktu deployment, migrasi, konfigurasi proses, hasil test, hasil smoke test, dan penanggung jawab rilis.",
    ])

    heading(ctx, "9. Scheduler dan Proses Latar Belakang")
    table(ctx, [
        ["Proses", "Konfigurasi produksi", "Cara memeriksa"],
        ["Scheduler Laravel", "Panggil php artisan schedule:run setiap menit melalui cron atau scheduler penyedia.", "php artisan schedule:list; cek log eksekusi dan transisi jatuh tempo."],
        ["Sinkronisasi tahap program", "Terdaftar setiap menit dengan withoutOverlapping.", "Jadwal yang lewat tertutup dan tahap program sesuai hasil seleksi."],
        ["Transisi tahap tenant", "Terdaftar setiap menit dengan withoutOverlapping.", "Transisi effective_on hari ini berubah dari scheduled menjadi applied."],
        ["Queue worker", "Jalankan sebagai proses terpisah bila QUEUE_CONNECTION=database dan pekerjaan queue dipakai.", "Pantau jobs dan failed_jobs; restart worker setelah rilis."],
    ])
    paragraph(ctx, "Fallback pada request admin dan tenant membantu menerapkan transisi jatuh tempo, tetapi tidak boleh dijadikan pengganti scheduler karena proses seharusnya tetap berjalan tanpa menunggu pengguna membuka halaman.")

    heading(ctx, "10. Pemeriksaan Pascadeploy")
    table(ctx, [
        ["Pemeriksaan", "Hasil yang diharapkan"],
        ["Aplikasi dan HTTPS", "Halaman publik terbuka tanpa error aset; APP_DEBUG=false."],
        ["Login", "Email dan Google mengarahkan role super_admin, user, dan tenant ke area yang benar."],
        ["Pendaftaran dan seleksi", "Pendaftaran, perbaikan berkas, wawancara, validasi lapangan, dan penetapan tenant mengikuti urutan."],
        ["Drive dan profil", "Unggah, unduh, hapus, tautan video, referensi data awal, checklist, logo, dan foto berfungsi."],
        ["Pembelajaran", "Tiga klasikal, bank soal, timer, tes aktif/nonaktif, video berurutan, dan penguncian materi bekerja."],
        ["Transisi tenant", "Tanggal efektif diterapkan, riwayat tercatat, menu tenant berubah, dan rentang dua tahun tampil."],
        ["Jadwal laporan", "Pola 1, 3, 6, 12 bulan atau khusus menghasilkan periode tanpa tumpang tindih."],
        ["Laporan", "Draf, kirim, perbaikan, kirim ulang, verifikasi, dan batas periode berjalan sesuai aturan."],
        ["Grafik", "Hanya laporan terverifikasi muncul sebagai garis dan perbandingan antarperiode."],
        ["Fitur lama", "Monitoring Rutin dan Evaluasi Formal tidak memiliki menu, route aktif, maupun tabel."],
        ["Log dan scheduler", "Tidak ada error berulang atau rahasia; schedule:run berjalan dan tidak tumpang tindih."],
    ])

    heading(ctx, "11. Rollback dan Penanganan Masalah")
    paragraph(ctx, "Rollback aplikasi memakai commit stabil terakhir. Jangan menjalankan migrate:rollback secara otomatis pada produksi, terutama setelah migrasi penghapusan tabel lama. Pulihkan database hanya dari backup terverifikasi setelah dampak dan kehilangan transaksi dinilai.")
    numbers(ctx, [
        "Aktifkan maintenance mode jika gangguan berisiko merusak data.",
        "Catat waktu, commit, migrasi, konfigurasi, log, gejala, serta langkah yang sudah dilakukan tanpa menyalin rahasia.",
        "Jika masalah hanya pada kode dan skema kompatibel, kembali ke commit stabil lalu build dan optimize ulang.",
        "Jika skema atau data rusak, pulihkan backup terverifikasi dan catat transaksi setelah titik backup yang harus direkonsiliasi.",
        "Uji login, Drive, seleksi, pembelajaran, transisi, laporan, dan grafik sebelum menjalankan php artisan up.",
        "Dokumentasikan penyebab, dampak, pemulihan, dan pencegahan.",
    ])

    heading(ctx, "12. Backup dan Pemeliharaan")
    table(ctx, [
        ["Elemen", "Ketentuan minimum"],
        ["Database", "Simpan akun, program, seleksi, profil, materi, asesmen, progres, transisi, periode, dan laporan. Backup sebelum migrasi serta secara terjadwal."],
        ["Google Drive", "Folder akar dimiliki akun organisasi; simpan inventaris dan batasi penghapusan permanen."],
        ["Media lokal", "Backup storage privat untuk logo dan foto tenant bersama konfigurasi aplikasi yang diperlukan."],
        ["Lokasi backup", "Terpisah dari server aplikasi, terenkripsi bila tersedia, dan tidak disimpan di GitHub."],
        ["Verifikasi", "Pastikan file tidak kosong dan lakukan uji restore berkala pada lingkungan terpisah."],
        ["Pencatatan", "Catat waktu, ukuran, lingkungan, commit, hasil, retensi, lokasi, dan pelaksana."],
    ])
    table(ctx, [
        ["Frekuensi", "Yang diperiksa"],
        ["Harian saat program aktif", "Pendaftaran, unggahan gagal, keputusan seleksi, laporan jatuh tempo, scheduler, dan error log."],
        ["Mingguan", "Akses Drive, izin video, progres belajar, transisi pending, laporan revisi, dan failed_jobs."],
        ["Bulanan", "Backup/restore sampel, akun aktif, token OAuth, kapasitas, satuan laporan, dan pembaruan dependensi."],
        ["Sebelum rilis", "UAT, test, build, HTTPS, OAuth, scheduler, backup, restore, rollback, dan penanggung jawab."],
    ])

    heading(ctx, "13. Pengelolaan Akses")
    bullets(ctx, [
        "Gunakan akun organisasi untuk Google Cloud, Drive, hosting, domain, database, email, dan Super Admin produksi.",
        "Berikan hak minimum sesuai tugas; pengembang tidak harus menjadi Super Admin produksi.",
        "Aktifkan autentikasi dua faktor dan audit akses secara berkala.",
        "Jangan mengirim password atau token melalui dokumen, commit, spreadsheet umum, screenshot, atau grup pesan.",
        "Cabut akses dan rotasi rahasia paling lambat satu hari kerja setelah personel selesai bertugas atau saat insiden.",
    ])

    heading(ctx, "14. Informasi Produksi yang Harus Diisi")
    paragraph(ctx, "Isi tabel ini pada salinan internal setelah keputusan resmi tersedia. Jangan menuliskan password, token, atau nilai rahasia.")
    table(ctx, [
        ["Item", "Keterangan"],
        ["Status produksi", "Belum dinyatakan siap"],
        ["Penyedia hosting dan paket", "[diisi setelah diputuskan]"],
        ["Domain dan masa berlaku", "[diisi]"],
        ["Penanggung jawab teknis", "[diisi]"],
        ["Pemilik akun Google resmi", "[diisi]"],
        ["Cron scheduler", "[penyedia, perintah, zona waktu, dan bukti berjalan]"],
        ["Queue worker", "[diisi bila digunakan]"],
        ["Lokasi, retensi, dan jadwal backup", "[diisi]"],
        ["Hasil uji restore dan rollback", "[diisi]"],
        ["Commit produksi terakhir", "[diisi; baseline dokumentasi ed0ba2b]"],
        ["Kontak insiden", "[diisi]"],
    ])

    heading(ctx, "15. Checklist Serah Terima")
    bullets(ctx, [
        "Versi dokumen, baseline commit, daftar known issue, dan pekerjaan tertunda sudah diperbarui.",
        "Penerus dapat menjalankan instalasi, migrasi, test, build, scheduler, dan sinkronisasi Drive.",
        "Akses hosting, domain, database, Google Cloud, Drive, email, dan Super Admin dialihkan dengan aman.",
        "Backup terakhir tersedia dan restore, rollback, scheduler, serta smoke test telah dibuktikan.",
        "Password atau token pribadi telah dirotasi dan tidak tersimpan dalam repositori atau dokumen.",
        "UAT mencakup alur sampai tenant serta alur Pasca-Inkubasi dari transisi sampai grafik.",
        "Pemilik operasional dan jalur eskalasi insiden telah ditetapkan.",
    ])

    sanitize_replacement_chars(ctx["doc"])
    ctx["output"].parent.mkdir(parents=True, exist_ok=True)
    ctx["doc"].save(ctx["output"])
    return ctx["output"]


if __name__ == "__main__":
    print(build_developer_guide())
    print(build_deployment_guide())
