from copy import deepcopy
from datetime import datetime
from pathlib import Path

from docx import Document
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.table import Table


SOURCE = Path(r"C:\Users\ASUS\Downloads\dokumen inbis\INBIS-TEC-001_Dokumentasi_Teknis_Sistem_v1_1.docx")
OUTPUT = Path(r"C:\Users\ASUS\Downloads\dokumen inbis\INBIS-TEC-001_Dokumentasi_Teknis_Sistem_v1_2.docx")


def set_cell_text(cell, text):
    text = str(text)
    first_paragraph = cell.paragraphs[0]
    first_run = first_paragraph.runs[0] if first_paragraph.runs else first_paragraph.add_run()
    first_run.text = text
    for run in first_paragraph.runs[1:]:
        run.text = ""
    for paragraph in cell.paragraphs[1:]:
        for run in paragraph.runs:
            run.text = ""


def set_row_text(row, values):
    for cell, value in zip(row.cells, values):
        set_cell_text(cell, value)


def append_cloned_row(table, source_row, values):
    table._tbl.append(deepcopy(source_row._tr))
    row = table.rows[-1]
    set_row_text(row, values)
    return row


def add_table_from_prototype(document, prototype_xml, rows):
    table_xml = deepcopy(prototype_xml)
    template_rows = table_xml.findall(qn("w:tr"))
    header_template = deepcopy(template_rows[0])
    data_template = deepcopy(template_rows[1])
    for row in template_rows:
        table_xml.remove(row)
    table_xml.append(header_template)
    for _ in rows[1:]:
        table_xml.append(deepcopy(data_template))

    placeholder = document.add_table(rows=1, cols=len(rows[0]))
    placeholder._tbl.addnext(table_xml)
    placeholder._element.getparent().remove(placeholder._element)
    table = Table(table_xml, document)
    for row, values in zip(table.rows, rows):
        set_row_text(row, values)
    return table


def add_paragraph(document, text, style):
    paragraph = document.add_paragraph(style=style)
    paragraph.add_run(text)
    return paragraph


def add_list_item(document, text, prototype, num_id):
    paragraph_xml = deepcopy(prototype)
    num_id_node = paragraph_xml.find("./w:pPr/w:numPr/w:numId", paragraph_xml.nsmap)
    num_id_node.set(qn("w:val"), str(num_id))
    for text_node in paragraph_xml.xpath(".//w:t"):
        text_node.text = ""
    runs = paragraph_xml.xpath(".//w:r")
    if runs:
        text_nodes = runs[0].xpath(".//w:t")
        if text_nodes:
            text_nodes[0].text = text
        else:
            from docx.oxml import OxmlElement
            node = OxmlElement("w:t")
            node.text = text
            runs[0].append(node)
    document._body._element.insert(-1, paragraph_xml)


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


doc = Document(SOURCE)
doc.core_properties.title = "Dokumentasi Teknis Sistem INBIS BDI Medan"
doc.core_properties.subject = "Arsitektur, modul, data, keamanan, dan status pengujian sistem INBIS"
doc.core_properties.modified = datetime(2026, 12, 16)

heading_1_style = doc.paragraphs[7].style
heading_2_style = doc.paragraphs[4].style
normal_style = doc.paragraphs[0].style
list_prototype = deepcopy(doc.paragraphs[22]._p)
numbered_num_id = int(list_prototype.find("./w:pPr/w:numPr/w:numId", list_prototype.nsmap).get(qn("w:val")))
bullet_num_id = 3
two_column_prototype = deepcopy(doc.tables[3]._tbl)
three_column_prototype = deepcopy(doc.tables[5]._tbl)

# Metadata dan riwayat versi.
metadata = doc.tables[0]
set_cell_text(metadata.cell(1, 1), "1.2")
set_cell_text(metadata.cell(2, 1), "Draft untuk review")
set_cell_text(metadata.cell(3, 1), "16 Desember 2026")

revision_table = doc.tables[1]
append_cloned_row(
    revision_table,
    revision_table.rows[-1],
    [
        "1.2",
        "16 Des 2026",
        "Menyelaraskan arsitektur dengan bank soal dan tes pembelajaran, penguncian progres, profil tenant, kendali fase, pelaporan Pasca-Inkubasi, penghapusan monitoring rutin dan evaluasi formal, serta hasil uji terbaru.",
        "[Nama penyusun]",
    ],
)

for section in doc.sections:
    for paragraph in section.footer.paragraphs:
        for run in paragraph.runs:
            if "v1.1" in run.text:
                run.text = run.text.replace("v1.1", "v1.2")

# Pertahankan sampul, metadata, riwayat revisi, dan pemeriksaan dokumen; bangun ulang isi teknis setelah tabel pemeriksaan.
body = doc._body._element
last_kept = doc.tables[2]._tbl
for element in list(body):
    if element is last_kept:
        break
else:
    raise RuntimeError("Tabel pemeriksaan dokumen tidak ditemukan.")

remove = False
for element in list(body):
    if remove and element.tag != qn("w:sectPr"):
        body.remove(element)
    if element is last_kept:
        remove = True


add_paragraph(doc, "1. Tujuan dan Cara Membaca Dokumen", heading_1_style)
add_paragraph(
    doc,
    "Dokumen ini menjelaskan kondisi teknis sistem pada 16 Desember 2026: arsitektur, peran, modul, aturan bisnis, alur seleksi dan pembelajaran, transisi fase tenant, pelaporan Pasca-Inkubasi, model data, integrasi, keamanan, peta kode, pengujian, dan risiko. Pembaca utamanya adalah pengembang atau peserta magang berikutnya serta mentor yang perlu menilai kesiapan sistem.",
    normal_style,
)
add_paragraph(doc, "Dokumen ini tidak memuat nilai kredensial atau data pribadi peserta. Gunakan dokumen pendamping berikut sesuai kebutuhan:", normal_style)
add_table_from_prototype(doc, two_column_prototype, [
    ["Kode", "Gunakan untuk"],
    ["INBIS-DEP-001", "Instalasi lokal, konfigurasi environment, setup Google, deployment, scheduler, backup, dan rollback."],
    ["INBIS-DEV-001", "Aturan bisnis yang harus dipertahankan, pola kode, cara menambah fitur, dan onboarding pengembang."],
    ["INBIS-USR-001", "Cara memakai sistem bagi pengguna, Super Admin, dan tenant."],
    ["INBIS-TST-001", "Test case manual, hasil aktual, status Pass atau Fail, dan bukti pengujian."],
])


add_paragraph(doc, "2. Identitas Sistem", heading_1_style)
add_table_from_prototype(doc, two_column_prototype, [
    ["Atribut", "Nilai"],
    ["Nama sistem", "Sistem Informasi Inkubator Bisnis (INBIS) BDI Medan"],
    ["Repositori", "https://github.com/syahlikurniawan332/inkubis"],
    ["Branch acuan", "main"],
    ["Commit HEAD", "ed0ba2b; dokumen juga mencakup perubahan lokal per 16 Desember 2026"],
    ["Basis data", "MySQL"],
    ["Penyimpanan dokumen", "Google Drive melalui filesystem disk google"],
    ["Penyimpanan media profil", "Storage lokal privat melalui aplikasi"],
    ["Konfigurasi deployment", "app.yaml dan Anybuild (Wasmer) di repositori; lihat INBIS-DEP-001"],
    ["Status produksi", "Belum dinyatakan siap produksi; UAT, akun resmi, backup, scheduler, dan smoke test masih harus diselesaikan"],
])
add_paragraph(
    doc,
    "Sistem mengelola program dan pendaftaran, seleksi calon tenant, pembelajaran Masa-Inkubasi dengan pre-test dan post-test, profil usaha tenant, dokumen, penetapan fase tenant, serta laporan berkala Pasca-Inkubasi. Keputusan operasional, seleksi, aktivasi tes, transisi fase, jadwal laporan, dan verifikasi laporan berada pada Super Admin.",
    normal_style,
)


add_paragraph(doc, "3. Arsitektur dan Teknologi", heading_1_style)
add_paragraph(
    doc,
    "Aplikasi berpola monolit Laravel dengan antarmuka Vue melalui Inertia. Browser mengirim permintaan ke route Laravel; middleware memeriksa autentikasi dan role; controller menjalankan validasi dan aturan bisnis; model Eloquent berinteraksi dengan MySQL; lalu Inertia mengirim data ke halaman Vue. Pekerjaan terjadwal menyinkronkan fase program dan menerapkan keputusan transisi tenant yang sudah jatuh tempo.",
    normal_style,
)
add_table_from_prototype(doc, three_column_prototype, [
    ["Lapisan", "Teknologi", "Tanggung jawab"],
    ["Antarmuka", "Vue 3, Inertia 2, Tailwind CSS", "Halaman publik, pengguna, Super Admin, dan tenant; formulir responsif serta grafik garis laporan."],
    ["Aplikasi", "Laravel 12, PHP 8.2 atau lebih baru", "Route, autentikasi, validasi, policy, transaksi, scheduler, dan proses bisnis."],
    ["Data", "MySQL", "Akun, program, pendaftaran, seleksi, tenant, materi, bank soal, progres belajar, dokumen, transisi fase, laporan Pasca-Inkubasi, session, cache, dan queue."],
    ["File", "Google Drive dan storage lokal privat", "Dokumen program di Drive; logo dan foto produk tenant di storage lokal privat."],
    ["Build", "Vite 7 dan npm", "Kompilasi aset Vue dan CSS untuk produksi."],
    ["Pengujian", "PHPUnit 11 melalui Laravel Test", "Pengujian otomatis autentikasi, seleksi, pembelajaran, operasional, profil, penghapusan fitur lama, dan Pasca-Inkubasi."],
])


add_paragraph(doc, "4. Peran dan Kontrol Akses", heading_1_style)
add_table_from_prototype(doc, three_column_prototype, [
    ["Role", "Hak utama", "Pembatasan penting"],
    ["super_admin", "Mengelola program, pendaftaran, seleksi, pengguna, materi, bank soal, tes, fase tenant, periode laporan, dan pemeriksaan laporan.", "Satu-satunya penanggung jawab operasional pada konfigurasi saat ini."],
    ["user", "Mendaftar program, mengirim atau memperbaiki berkas, serta memantau hasil seleksi.", "Belum memperoleh fungsi tenant sebelum keputusan akhir diterima."],
    ["tenant", "Mengelola profil usaha dan produk, dokumen, pembelajaran berurutan, serta laporan Pasca-Inkubasi ketika fasenya memenuhi syarat.", "Hanya mengakses tenant, program, progres belajar, dokumen, dan laporan miliknya."],
])
add_paragraph(
    doc,
    "Route sensitif memakai middleware auth dan role. Akses file juga diperiksa melalui kepemilikan, penerima, program, dan status. Controller tetap melakukan pemeriksaan objek agar manipulasi URL atau ID tidak dapat menembus batas tenant dan program.",
    normal_style,
)


add_paragraph(doc, "5. Modul dan Status", heading_1_style)
add_paragraph(doc, "Kolom status mencerminkan kondisi sistem pada 16 Desember 2026.", normal_style)
add_table_from_prototype(doc, three_column_prototype, [
    ["Modul", "Fungsi", "Status"],
    ["Halaman publik", "Informasi program, pendaftaran aktif, materi umum, login, dan Pendaftaran Saya.", "Fungsi tersedia."],
    ["Autentikasi", "Registrasi, login, verifikasi email, reset password, dan login Google.", "Fungsi dan automated test tersedia."],
    ["Program dan jadwal", "Program, tahap inkubasi, periode pendaftaran, sinkronisasi tahap, dan folder Drive.", "Fungsi tersedia; UAT operasional masih berlangsung."],
    ["Seleksi calon tenant", "Pemeriksaan berkas, wawancara, validasi lapangan, dan penetapan tenant.", "Fungsi dan automated test tersedia; test case manual dilanjutkan."],
    ["Materi pembelajaran", "Klasikal, materi, sub-bab, video, urutan, draf, terbit, dan pembatasan pengelolaan pada Masa-Inkubasi.", "Fungsi dan automated test tersedia."],
    ["Bank soal dan tes", "Satu bank per materi, soal pilihan ganda, impor Word, pre-test, post-test, timer, acak soal dan pilihan, nilai lulus, serta batas percobaan.", "Fungsi dan automated test tersedia."],
    ["Progres pembelajaran", "Urutan pre-test, video atau sub-bab, post-test, lalu materi berikutnya; item terkunci sampai prasyarat terpenuhi.", "Fungsi dan automated test tersedia."],
    ["Profil tenant", "Data usaha terkini, referensi data awal seleksi, wilayah, legalitas, tenaga kerja, logo, produk, foto, dan checklist kelengkapan.", "Fungsi dan automated test tersedia."],
    ["Dokumen", "Unggah, akses, unduh, hapus, validasi, serta folder program dan tenant.", "Fungsi tersedia; perlu verifikasi pada akun Drive resmi."],
    ["Transisi fase tenant", "Keputusan admin untuk memindahkan tenant dari Masa-Inkubasi ke Pasca-Inkubasi pada tanggal efektif.", "Fungsi dan automated test tersedia; scheduler produksi wajib aktif."],
    ["Pelaporan Pasca-Inkubasi", "Jadwal berulang, draf, pengiriman, revisi, verifikasi, metrik usaha, dan grafik garis per periode.", "Fungsi dan automated test tersedia; struktur indikator masih dapat berubah setelah kebutuhan resmi diterima."],
    ["Monitoring rutin dan evaluasi formal", "Fitur indikator bulanan dan evaluasi formal versi sebelumnya.", "Dihapus dari route, controller, model, antarmuka, dan tabel aktif melalui migrasi 15 Desember 2026."],
])


add_paragraph(doc, "6. Alur Seleksi Calon Tenant", heading_1_style)
add_paragraph(
    doc,
    "Pendaftaran yang disetujui tidak langsung mengubah akun menjadi tenant. Tiga tahap seleksi harus lulus sebelum keputusan akhir dapat disimpan.",
    normal_style,
)
selection_num_id = restarted_numbering(doc, numbered_num_id)
for item in [
    "User mengirim formulir dan satu paket berkas pada jadwal pendaftaran aktif.",
    "Super Admin memeriksa kelengkapan berkas: lengkap, perlu perbaikan, atau ditolak. Catatan hanya diwajibkan untuk perbaikan dan penolakan.",
    "Jika berkas lengkap, Super Admin membuat jadwal wawancara lalu menyimpan hasil lulus atau tidak lulus.",
    "Jika wawancara lulus, Super Admin menyimpan hasil validasi usaha di lapangan.",
    "Jika seluruh tahap lulus, Super Admin menetapkan diterima atau tidak dipilih. Penerimaan membuat data tenant, menautkannya ke pendaftaran sumber, mengubah role user menjadi tenant, dan menempatkan tenant pada Masa-Inkubasi dalam satu transaksi.",
    "Peserta yang diterima melihat halaman sukses terlebih dahulu, lalu dapat menuju dashboard tenant.",
]:
    add_list_item(doc, item, list_prototype, selection_num_id)
add_paragraph(
    doc,
    "Tahap seleksi disimpan sebagai documents, interview, dan field_validation. Riwayat perubahan disimpan agar urutan keputusan dapat ditelusuri. Data awal dari formulir pendaftaran tetap dipertahankan sebagai referensi terkunci, sedangkan Profil Usaha merekam kondisi usaha terkini.",
    normal_style,
)


add_paragraph(doc, "7. Pembelajaran Masa-Inkubasi", heading_1_style)
add_paragraph(doc, "7.1 Konfigurasi oleh Super Admin", heading_2_style)
add_paragraph(
    doc,
    "Pengelolaan pembelajaran berada dalam satu halaman dengan tiga tab: Materi, Bank Soal, dan Pengaturan Tes. Konten yang dikelola admin dibatasi pada tahap Masa-Inkubasi.",
    normal_style,
)
for item in [
    "Materi berada dalam Klasikal 1 sampai Klasikal 3, memiliki sub-bab, video Google Drive, urutan, dan status terbit.",
    "Setiap materi hanya memiliki satu bank soal. Nama bank mengikuti nama materi sehingga soal antarmateri tidak tercampur.",
    "Soal berupa pilihan A sampai D, jawaban benar, penjelasan opsional, status aktif, dan urutan. Admin dapat menambah manual atau mengimpor dokumen Word setelah melihat template dan pratinjau.",
    "Pengaturan tes berada pada materi, bukan pada soal: jumlah soal pre-test dan post-test, durasi, percobaan post-test, nilai lulus, pengacakan, dan status aktif atau nonaktif.",
    "Tes aktif dapat dipakai tenant. Tes nonaktif tetap terlihat sebagai bagian materi tetapi tidak dapat dimulai.",
]:
    add_list_item(doc, item, list_prototype, bullet_num_id)

add_paragraph(doc, "7.2 Urutan yang Wajib Diselesaikan Tenant", heading_2_style)
learning_num_id = restarted_numbering(doc, numbered_num_id)
for item in [
    "Tenant menyelesaikan pre-test satu kali. Nilai pre-test dicatat sebagai baseline dan tidak menjadi syarat lulus.",
    "Setelah pre-test terkirim, video atau pelajaran pertama terbuka. Tenant harus membuka video sebelum dapat menandainya selesai.",
    "Pelajaran berikutnya terbuka setelah pelajaran sebelumnya selesai. Tenant tidak dapat melompat ke sub-bab atau materi lain melalui URL langsung.",
    "Post-test berada setelah seluruh video materi selesai. Tenant harus mencapai nilai minimum; percobaan dibatasi sesuai pengaturan admin.",
    "Materi berikutnya terbuka setelah post-test materi sebelumnya lulus. Soal dan pilihan dapat diacak; penghitung waktu meneruskan sisa waktu dari server dan mengirim jawaban yang tersedia saat waktu habis.",
]:
    add_list_item(doc, item, list_prototype, learning_num_id)
add_paragraph(
    doc,
    "Rekaman progres disimpan per user dan materi. learning_assessment_attempts menyimpan snapshot ID soal, jawaban, skor, kelulusan, waktu mulai, dan waktu kirim. learning_lesson_progress menyimpan waktu video dibuka dan diselesaikan.",
    normal_style,
)


add_paragraph(doc, "8. Transisi Fase dan Pelaporan Pasca-Inkubasi", heading_1_style)
add_paragraph(doc, "8.1 Kendali Fase Tenant", heading_2_style)
add_paragraph(
    doc,
    "Sistem tidak memindahkan tenant ke Pasca-Inkubasi hanya berdasarkan waktu sejak diterima. Super Admin menentukan tanggal efektif untuk setiap tenant yang masih berada pada Masa-Inkubasi. Keputusan masa depan dapat dibatalkan; keputusan yang jatuh tempo diterapkan oleh TenantStageTransitionManager. Scheduler menjalankan pemeriksaan setiap menit dengan proteksi withoutOverlapping, dan keputusan dengan tanggal hari ini juga dicoba segera setelah disimpan.",
    normal_style,
)
add_table_from_prototype(doc, two_column_prototype, [
    ["Status transisi", "Makna"],
    ["scheduled", "Keputusan admin tersimpan dan menunggu tanggal efektif."],
    ["applied", "Tahap tenant sudah berubah dari Masa-Inkubasi menjadi Pasca-Inkubasi."],
    ["cancelled", "Keputusan dibatalkan admin atau tidak lagi sesuai dengan tahap tenant saat diterapkan."],
])

add_paragraph(doc, "8.2 Periode dan Laporan", heading_2_style)
for item in [
    "Super Admin membuat rangkaian periode per program dengan pola 1, 3, 6, atau 12 bulan, atau interval khusus, paling lama dua tahun. Sistem membuat setiap periode, tanggal akhir, dan batas kirim; rentang pada program yang sama tidak boleh tumpang tindih.",
    "Tenant hanya melihat dan mengisi periode yang aktif, berada dalam jendela Pasca-Inkubasinya, dan sesuai program. Tenant pada fase lain tidak dapat menyimpan laporan melalui antarmuka maupun route langsung.",
    "Laporan mencatat omzet rupiah, jumlah produksi, satuan produksi, jumlah terjual, tenaga kerja, pencapaian, kendala, kebutuhan pendampingan, dan catatan tambahan.",
    "Alur status adalah draft, submitted, revision_required, lalu verified. Draf dan revisi dapat diedit tenant; laporan submitted dikunci selama pemeriksaan; Super Admin mengembalikan revisi atau memverifikasi.",
    "Hanya laporan verified yang masuk ke grafik garis omzet, produksi dan penjualan, serta tenaga kerja pada halaman admin dan tenant.",
]:
    add_list_item(doc, item, list_prototype, bullet_num_id)


add_paragraph(doc, "9. Model Data Utama", heading_1_style)
add_table_from_prototype(doc, three_column_prototype, [
    ["Kelompok", "Tabel utama", "Keterangan"],
    ["Akun", "users", "Nama, email, password terenkripsi, verifikasi, dan role."],
    ["Program", "inkubis_programs, inkubis_stages, jadwal_pendaftarans", "Program, tahap, dan periode pendaftaran."],
    ["Seleksi", "form_pendaftarans, inkubis_registration_stages, inkubis_registration_histories", "Formulir, status tiap tahap, keputusan, catatan, dan audit trail."],
    ["Tenant", "inkubis_tenants, tenant_stage_transitions", "Profil usaha, hubungan akun dan program, tahap tenant saat ini, pendaftaran sumber, dan keputusan transisi fase."],
    ["Dokumen", "inkubis_documents, inkubis_document_accesses", "Metadata file, pemilik, kategori, akses penerima, dan validasi."],
    ["Materi", "learning_stages, learning_classicals, learning_materials, learning_submaterials, learning_lessons", "Struktur, urutan, publikasi, dan video materi."],
    ["Bank soal dan tes", "learning_question_banks, learning_questions, learning_assessment_settings", "Satu bank per materi, soal aktif, serta aturan pre-test dan post-test per materi."],
    ["Progres belajar", "learning_assessment_attempts, learning_lesson_progress", "Percobaan tes, snapshot soal, jawaban, skor, kelulusan, dan penyelesaian video."],
    ["Pasca-Inkubasi", "post_incubation_periods, post_incubation_reports", "Periode per program, batas kirim, metrik usaha, status laporan, dan hasil review."],
])
add_paragraph(
    doc,
    "Status penting: pendaftaran in_review, awaiting_final, accepted, rejected; keputusan tahap pending, in_progress, scheduled, passed, revision, failed; laporan Pasca-Inkubasi draft, submitted, revision_required, verified; transisi tenant scheduled, applied, cancelled; role super_admin, user, tenant.",
    normal_style,
)


add_paragraph(doc, "10. Integrasi Eksternal", heading_1_style)
add_table_from_prototype(doc, three_column_prototype, [
    ["Integrasi", "Pemakaian", "Variabel konfigurasi"],
    ["Google Drive", "Penyimpanan berkas pendaftaran, dokumen program atau tenant, dan video materi melalui URL Drive.", "GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GOOGLE_DRIVE_REFRESH_TOKEN, GOOGLE_DRIVE_FOLDER"],
    ["Google OAuth", "Login melalui akun Google; callback APP_URL/auth-google-callback.", "GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, APP_URL"],
    ["Wilayah Indonesia", "Pilihan provinsi, kabupaten atau kota, dan kecamatan pada profil tenant.", "WILAYAH_API_URL"],
])
add_paragraph(doc, "10.1 Struktur Folder Google Drive", heading_2_style)
add_paragraph(doc, "Nama folder program menjadi akar struktur. Folder pendaftar dan tenant memakai ID dan slug nama untuk mengurangi benturan nama. Subfolder standar:", normal_style)
for item in ["01 Pendaftaran", "02 Materi Program", "03 Data Tenant", "04 Laporan Tenant", "05 Dokumen Internal"]:
    add_list_item(doc, item, list_prototype, bullet_num_id)
add_paragraph(
    doc,
    "Database hanya menyimpan metadata file. Database dan Google Drive tidak memiliki transaksi atomik bersama; operasi aplikasi melakukan kompensasi pada beberapa kegagalan, tetapi logging dan pengujian akun resmi tetap diperlukan. Langkah setup serta penanganan token ada di INBIS-DEP-001.",
    normal_style,
)


add_paragraph(doc, "11. Kontrol Keamanan", heading_1_style)
for item in [
    "Autentikasi Laravel, hash password, session database, verifikasi email, dan middleware role.",
    "Pemeriksaan kepemilikan serta program sebelum membaca, menghapus, memvalidasi, atau membagikan file.",
    "Validasi tipe, ukuran, dan lokasi berkas di sisi server; media profil dilayani melalui route yang memeriksa akses.",
    "Transaksi database dan row lock pada keputusan akhir seleksi serta transisi fase untuk mencegah data ganda atau perubahan parsial.",
    "Pemeriksaan server-side pada urutan belajar, kepemilikan attempt, status tes, waktu, jumlah jawaban, tahap tenant, periode aktif, dan status laporan; penguncian antarmuka bukan satu-satunya kontrol.",
    "Jawaban benar tidak dikirim bersama payload soal kepada tenant. Skor dihitung di server dari ID soal yang disimpan saat attempt dibuat.",
    "Kredensial disimpan di environment, bukan di repositori atau dokumen. APP_DEBUG harus false pada produksi dan log tidak boleh memuat rahasia atau data pribadi berlebihan.",
]:
    add_list_item(doc, item, list_prototype, bullet_num_id)


add_paragraph(doc, "12. Peta Kode", heading_1_style)
add_table_from_prototype(doc, two_column_prototype, [
    ["Lokasi", "Fungsi"],
    ["routes/web.php", "Route halaman dan operasi utama beserta middleware auth dan role."],
    ["routes/console.php", "Scheduler sinkronisasi tahap program dan penerapan transisi fase tenant setiap menit."],
    ["app/Http/Controllers", "Operasi user dan tenant, dokumen, profil, pembelajaran, progres, dan laporan Pasca-Inkubasi."],
    ["app/Http/Controllers/Admin", "Seleksi, program, pengguna, materi, bank soal, pengaturan tes, transisi fase, periode, dan review laporan."],
    ["app/Models", "Model Eloquent, konstanta status, cast, dan relasi data."],
    ["app/Policies", "Aturan akses objek dan dokumen."],
    ["app/Support", "Struktur Drive, kelengkapan profil, sinkronisasi program, progres pembelajaran, impor soal, dan transisi fase tenant."],
    ["resources/js/Pages", "Halaman Vue per area aplikasi, termasuk pembelajaran dan Pasca-Inkubasi admin serta tenant."],
    ["resources/js/Components", "Komponen bersama: sidebar, dialog, notifikasi, dokumen, jadwal, dan grafik garis."],
    ["database/migrations", "Definisi dan perubahan skema, termasuk penghapusan fitur lama serta penambahan tes dan Pasca-Inkubasi."],
    ["tests/Feature", "Pengujian autentikasi, seleksi, operasional, materi, tes, progres, profil, fitur yang dihapus, dan Pasca-Inkubasi."],
])


add_paragraph(doc, "13. Status Pengujian", heading_1_style)
add_table_from_prototype(doc, three_column_prototype, [
    ["Area", "Bukti yang tersedia atau dibutuhkan", "Status per 16 Desember 2026"],
    ["Automated test", "php artisan test pada working tree dokumentasi.", "Lulus: 98 test dan 904 assertion; durasi 13,38 detik."],
    ["Build frontend", "npm run build setelah perubahan grafik garis.", "Lulus: Vite menyelesaikan build tanpa error; peringatan hanya data Browserslist yang belum diperbarui."],
    ["UAT", "INBIS-TST-001 berisi langkah, hasil aktual, status, dan bukti sampai tenant serta harus dilanjutkan untuk pembelajaran dan Pasca-Inkubasi.", "Dalam proses."],
    ["Google Drive dan OAuth", "Uji unggah, unduh, hapus, login, callback, dan pembaruan token memakai akun resmi.", "Perlu verifikasi lingkungan resmi."],
    ["Scheduler", "Uji schedule:run atau worker scheduler agar sinkronisasi tahap dan transisi tenant berjalan otomatis.", "Teruji oleh automated test pada logika; konfigurasi produksi belum diverifikasi."],
    ["Produksi", "Smoke test domain, HTTPS, database, queue, scheduler, storage, dan callback OAuth.", "Belum dilaksanakan."],
])


add_paragraph(doc, "14. Risiko dan Pekerjaan Lanjutan", heading_1_style)
add_table_from_prototype(doc, three_column_prototype, [
    ["Prioritas", "Risiko atau pekerjaan", "Tindakan yang diperlukan"],
    ["Tinggi", "Akun Google dan folder Drive resmi produksi belum dikonfirmasi.", "Tetapkan pemilik akun BDI, pindahkan OAuth Client dan folder Drive, lalu buat refresh token produksi."],
    ["Tinggi", "Domain, hosting, SSL, penanggung jawab, scheduler, queue, dan akses produksi belum dicatat lengkap.", "Lengkapi INBIS-DEP-001; pastikan scheduler berjalan setiap menit dan lakukan uji deploy serta rollback."],
    ["Tinggi", "UAT belum mencakup seluruh alur pembelajaran, transisi fase, pelaporan dua tahun, revisi, dan grafik.", "Lanjutkan INBIS-TST-001 dengan hasil aktual, bukti, dan persetujuan mentor atau client."],
    ["Tinggi", "Backup dan restore database serta metadata file belum diverifikasi.", "Tetapkan jadwal, lokasi, retensi, dan penanggung jawab; lakukan uji pemulihan."],
    ["Sedang", "Indikator laporan Pasca-Inkubasi masih berdasarkan kebutuhan sementara karena formulir resmi belum diterima.", "Validasi omzet, produksi, penjualan, tenaga kerja, satuan, serta frekuensi laporan dengan client sebelum produksi."],
    ["Sedang", "Kriteria bisnis untuk menetapkan tenant selesai Masa-Inkubasi belum dibakukan.", "Dokumentasikan keputusan rapat, pihak berwenang, bukti kelulusan, dan kondisi pembatalan; sistem tetap memakai tanggal efektif dari Super Admin."],
    ["Sedang", "README repositori masih berbasis skeleton Laravel.", "Ganti dengan README proyek yang memuat instalasi, struktur, testing, scheduler, dan tautan dokumentasi."],
    ["Sedang", "Daftar pemilik akun dan akses belum lengkap.", "Isi pada salinan internal yang aksesnya dibatasi tanpa menyalin nilai rahasia."],
    ["Sedang", "Kebijakan privasi, retensi, dan penghapusan data peserta belum didokumentasikan.", "Tetapkan jenis data, masa simpan, akses, ekspor, koreksi, dan prosedur penghapusan."],
])
add_paragraph(
    doc,
    "Pemeliharaan dokumen. Setiap perubahan role, seleksi, urutan pembelajaran, skema bank soal, aturan fase tenant, struktur laporan, status, tabel, integrasi Drive, atau scheduler harus diikuti pembaruan dokumen ini, panduan pengguna atau deployment yang terdampak, serta test case terkait.",
    normal_style,
)

OUTPUT.parent.mkdir(parents=True, exist_ok=True)
doc.save(OUTPUT)
print(OUTPUT)
