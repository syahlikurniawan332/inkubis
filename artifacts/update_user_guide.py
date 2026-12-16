from copy import deepcopy
from datetime import datetime
from pathlib import Path

from docx import Document
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.table import Table


SOURCE = Path(r"C:\Users\ASUS\Downloads\dokumen inbis\INBIS-USR-001_Panduan_Penggunaan_Sistem_v1_2.docx")
OUTPUT = Path(r"C:\Users\ASUS\Downloads\dokumen inbis\INBIS-USR-001_Panduan_Penggunaan_Sistem_v1_3.docx")


def set_cell_text(cell, text):
    first_paragraph = cell.paragraphs[0]
    first_run = first_paragraph.runs[0] if first_paragraph.runs else first_paragraph.add_run()
    first_run.text = str(text)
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


def add_paragraph(document, text, style):
    paragraph = document.add_paragraph(style=style)
    paragraph.add_run(text)
    return paragraph


def add_list_item(document, text, prototype, num_id):
    paragraph_xml = deepcopy(prototype)
    paragraph_xml.find("./w:pPr/w:numPr/w:numId", paragraph_xml.nsmap).set(qn("w:val"), str(num_id))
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


def find_num_id(document, number_format):
    numbering = document.part.numbering_part.element
    abstract_formats = {}
    for abstract in numbering.findall(qn("w:abstractNum")):
        level = abstract.find(qn("w:lvl"))
        abstract_formats[abstract.get(qn("w:abstractNumId"))] = level.find(qn("w:numFmt")).get(qn("w:val"))
    for number in numbering.findall(qn("w:num")):
        abstract_id = number.find(qn("w:abstractNumId")).get(qn("w:val"))
        if abstract_formats.get(abstract_id) == number_format:
            return int(number.get(qn("w:numId")))
    raise RuntimeError(f"Numbering format {number_format} tidak ditemukan.")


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
doc.core_properties.title = "Panduan Penggunaan Sistem INBIS BDI Medan"
doc.core_properties.subject = "Panduan pengguna, Super Admin, dan tenant untuk sistem INBIS"
doc.core_properties.modified = datetime(2026, 12, 16)

heading_1_style = doc.paragraphs[7].style
heading_2_style = doc.paragraphs[12].style
normal_style = doc.paragraphs[0].style
list_prototype = deepcopy(doc.paragraphs[13]._p)
two_column_prototype = deepcopy(doc.tables[3]._tbl)
three_column_prototype = deepcopy(doc.tables[4]._tbl)
numbered_num_id = find_num_id(doc, "decimal")
bullet_num_id = find_num_id(doc, "bullet")

metadata = doc.tables[0]
set_cell_text(metadata.cell(1, 1), "1.3")
set_cell_text(metadata.cell(2, 1), "Draft terkendali untuk review")
set_cell_text(metadata.cell(3, 1), "16 Desember 2026")

revision_table = doc.tables[1]
append_cloned_row(
    revision_table,
    revision_table.rows[-1],
    [
        "1.3",
        "16 Des 2026",
        "Menambahkan panduan profil usaha terbaru, kendali fase tenant, jadwal dan laporan Pasca-Inkubasi, revisi serta grafik; menghapus petunjuk Monitoring Rutin dan Evaluasi Formal yang sudah ditiadakan.",
        "[Nama penyusun]",
    ],
)

for section in doc.sections:
    for paragraph in section.footer.paragraphs:
        for run in paragraph.runs:
            if "v1.2" in run.text:
                run.text = run.text.replace("v1.2", "v1.3")

# Pertahankan sampul, riwayat revisi, dan pemeriksaan; perbarui isi panduan setelahnya.
body = doc._body._element
last_kept = doc.tables[2]._tbl
remove = False
for element in list(body):
    if remove and element.tag != qn("w:sectPr"):
        body.remove(element)
    if element is last_kept:
        remove = True


add_paragraph(doc, "1. Tujuan dan Pembaca", heading_1_style)
add_paragraph(
    doc,
    "Panduan ini membantu calon tenant, Super Admin, dan tenant memakai sistem tanpa pengetahuan pemrograman. Isinya sesuai dengan kondisi sistem pada 16 Desember 2026 dan masih berstatus draft terkendali. Cari bagian sesuai peran Anda:",
    normal_style,
)
add_table_from_prototype(doc, two_column_prototype, [
    ["Peran Anda", "Baca bagian"],
    ["Pengguna atau calon tenant", "Bagian 2 dan 3 untuk akun, pendaftaran, perbaikan berkas, dan pemantauan seleksi."],
    ["Super Admin", "Bagian 2 dan 4 untuk program, seleksi, pembelajaran, fase tenant, jadwal laporan, pemeriksaan, dan grafik."],
    ["Tenant Masa-Inkubasi", "Bagian 2, 5, dan 6 untuk profil usaha, dokumen, serta pembelajaran berurutan."],
    ["Tenant Pasca-Inkubasi", "Bagian 2, 5, dan 7 untuk profil, dokumen, laporan berkala, revisi, dan grafik perkembangan."],
    ["Semua peran", "Bagian 8 bila menemui masalah."],
])


add_paragraph(doc, "2. Akses dan Akun", heading_1_style)
add_paragraph(
    doc,
    "Anda dapat masuk dengan email dan password, atau dengan akun Google bila integrasi Google sudah dikonfigurasi. Menu yang tampil mengikuti peran akun: Super Admin, user, atau tenant. Jangan membagikan password, kode reset, maupun akses akun Google kepada orang lain.",
    normal_style,
)
add_table_from_prototype(doc, three_column_prototype, [
    ["Kebutuhan", "Lokasi", "Catatan"],
    ["Daftar akun", "/register", "Membuat akun dengan peran user."],
    ["Masuk", "/login", "Gunakan email dan password, atau Google."],
    ["Lupa password", "/forgot-password", "Memerlukan konfigurasi email yang berfungsi."],
    ["Profil akun", "/profile", "Mengubah nama, email login, dan password."],
    ["Pendaftaran Saya", "Navigasi halaman publik", "Menampilkan program yang didaftarkan dan status seleksinya."],
    ["Dashboard Tenant", "/tenant-dashboard", "Tersedia setelah peserta diterima dan role berubah menjadi tenant."],
    ["Profil Usaha", "/tenant-profile", "Memperbarui kondisi usaha terkini dan melihat referensi data awal seleksi."],
    ["Materi Inkubasi", "Navigasi tenant", "Membuka materi sesuai urutan dan status tes."],
    ["Pasca-Inkubasi Admin", "/pasca-inkubasi", "Mengatur fase tenant, periode, pemeriksaan laporan, dan grafik."],
    ["Laporan Pasca-Inkubasi Tenant", "/laporan-pasca-inkubasi", "Tersedia bagi tenant yang sudah berada pada fase Pasca-Inkubasi."],
])


add_paragraph(doc, "3. Panduan Pengguna dan Calon Tenant", heading_1_style)
add_paragraph(doc, "3.1 Mendaftar Program", heading_2_style)
registration_num = restarted_numbering(doc, numbered_num_id)
for item in [
    "Masuk ke akun Anda dan buka halaman utama.",
    "Pilih program yang pendaftarannya sedang dibuka.",
    "Lengkapi identitas usaha, kategori atau produk, kontak, dan informasi lain yang diminta.",
    "Siapkan satu paket berkas dengan ukuran maksimal 10 MB. Proposal atau profil usaha menjadi isi utama. NIB atau legalitas, katalog atau sertifikat produk, dan ringkasan penjualan atau keuangan dilampirkan bila tersedia.",
    "Periksa data, kirim pendaftaran, lalu buka Pendaftaran Saya untuk memantau proses.",
]:
    add_list_item(doc, item, list_prototype, registration_num)
add_paragraph(doc, "Satu akun hanya dapat mendaftar sekali pada jadwal yang sama. Jika program belum dibuka atau periodenya sudah berakhir, tombol pendaftaran tidak tersedia.", normal_style)

add_paragraph(doc, "3.2 Memantau Seleksi", heading_2_style)
add_table_from_prototype(doc, three_column_prototype, [
    ["Tahap", "Yang terlihat", "Yang perlu Anda lakukan"],
    ["Kelengkapan berkas", "Status pemeriksaan. Catatan muncul bila berkas perlu diperbaiki atau ditolak.", "Unggah ulang satu paket lengkap jika diminta perbaikan."],
    ["Wawancara", "Tanggal, waktu, lokasi atau tautan, serta catatan persiapan.", "Hadir sesuai jadwal dan siapkan profil usaha."],
    ["Validasi lapangan", "Informasi bahwa tim INBIS akan menghubungi melalui telepon atau WhatsApp; sistem tidak menampilkan jadwal dan lokasi kunjungan.", "Pastikan nomor WhatsApp aktif dan lokasi usaha siap diperiksa."],
    ["Penetapan tenant", "Status diterima atau tidak dipilih, beserta alasan bila disampaikan.", "Jika diterima, buka halaman sukses lalu lanjut ke dashboard tenant."],
])


add_paragraph(doc, "4. Panduan Super Admin", heading_1_style)
add_paragraph(doc, "4.1 Menjalankan Seleksi", heading_2_style)
add_paragraph(doc, "Dashboard Super Admin adalah pusat kendali pendaftaran. Buka calon tenant untuk memeriksa profil, berkas, riwayat, dan tahap yang sedang berjalan.", normal_style)
selection_num = restarted_numbering(doc, numbered_num_id)
for item in [
    "Pada tahap berkas, pilih lengkap, perlu perbaikan, atau ditolak. Catatan untuk pendaftar hanya diperlukan untuk perbaikan atau penolakan.",
    "Setelah berkas lengkap, buat jadwal wawancara: tanggal, waktu, lokasi atau tautan, dan persiapan bila perlu.",
    "Setelah wawancara, simpan hasil lulus atau tidak lulus beserta ringkasan yang perlu diketahui pendaftar.",
    "Jika wawancara lulus, hubungi calon tenant melalui telepon atau WhatsApp untuk mengoordinasikan kunjungan validasi. Jadwal dan lokasi kunjungan tidak dimasukkan ke sistem.",
    "Setelah kunjungan, simpan keputusan validasi dan catatan hasil. Penetapan tenant baru tersedia bila berkas, wawancara, dan validasi lapangan telah lulus.",
    "Pada penetapan akhir, pilih diterima atau tidak dipilih. Penerimaan membuat profil tenant, mengubah peran akun, dan menempatkan tenant pada Masa-Inkubasi.",
]:
    add_list_item(doc, item, list_prototype, selection_num)

add_paragraph(doc, "4.2 Program dan Periode Pendaftaran", heading_2_style)
for item in [
    "Buat program dengan nama, deskripsi, tanggal pelaksanaan, dan informasi yang diperlukan. Tahap program diatur sistem.",
    "Buka periode pendaftaran dengan memilih program serta waktu mulai dan tutup. Selama periode aktif, tahap program menjadi Pra-Kewirausahaan.",
    "Setelah periode tutup, tahap program berubah menjadi Pra-Inkubasi untuk proses seleksi. Pendaftaran hanya dapat dibuka kembali sebelum program masuk Masa-Inkubasi.",
    "Setelah seluruh pendaftar diputuskan dan minimal satu peserta diterima, program berubah menjadi Masa-Inkubasi. Pastikan folder Drive program berhasil dibuat sebelum menerima unggahan nyata.",
]:
    add_list_item(doc, item, list_prototype, bullet_num_id)

add_paragraph(doc, "4.3 Mengelola Pembelajaran", heading_2_style)
for item in [
    "Buka Pembelajaran Inkubasi. Gunakan tab Materi untuk menyusun Klasikal 1 sampai 3, materi, sub-bab, video, urutan, draf, dan status terbit.",
    "Gunakan tab Bank Soal untuk memilih materi. Satu materi memiliki satu bank soal dan nama bank otomatis mengikuti materi.",
    "Tambahkan soal pilihan ganda secara manual, atau unduh template Word, isi sesuai format, periksa pratinjau, lalu impor.",
    "Gunakan tab Pengaturan Tes untuk menentukan jumlah soal pre-test dan post-test, durasi, percobaan post-test, nilai lulus, pengacakan, serta status aktif atau nonaktif.",
    "Pastikan jumlah soal aktif mencukupi sebelum mengaktifkan tes. Tes nonaktif tetap terlihat oleh tenant tetapi tidak dapat dimulai.",
]:
    add_list_item(doc, item, list_prototype, bullet_num_id)

add_paragraph(doc, "4.4 Mengelola Fase dan Pasca-Inkubasi", heading_2_style)
phase_num = restarted_numbering(doc, numbered_num_id)
for item in [
    "Buka menu Pasca-Inkubasi dan tab Fase Tenant. Pilih tenant yang masih berada pada Masa-Inkubasi, tentukan tanggal efektif, tambahkan catatan bila perlu, lalu simpan. Sistem mengikuti keputusan admin pada tanggal tersebut.",
    "Untuk keputusan masa depan yang salah, batalkan sebelum diterapkan. Tenant yang sudah berpindah akan memperoleh akses laporan Pasca-Inkubasi.",
    "Buka tab Jadwal Laporan. Pilih program, frekuensi 1, 3, 6, atau 12 bulan atau interval khusus, rentang pemantauan paling lama dua tahun, dan jumlah hari untuk batas kirim. Periksa ringkasan periode sebelum menyimpan.",
    "Aktifkan periode yang boleh diisi. Gunakan Edit untuk memperbaiki satu periode; hindari rentang yang bertumpuk pada program yang sama.",
    "Buka tab Pemeriksaan untuk melihat laporan tenant. Pilih Perlu diperbaiki dan beri catatan bila data belum memadai, atau pilih Terverifikasi bila data dapat dipakai.",
    "Buka tab Grafik untuk memilih tenant dan membandingkan garis omzet, produksi dan penjualan, serta tenaga kerja antarperiode. Hanya laporan terverifikasi yang masuk grafik.",
]:
    add_list_item(doc, item, list_prototype, phase_num)

add_paragraph(doc, "4.5 Ringkasan Menu Super Admin", heading_2_style)
add_table_from_prototype(doc, two_column_prototype, [
    ["Menu", "Kegiatan utama"],
    ["Ringkasan dan Seleksi", "Melihat pendaftar, memproses kelengkapan berkas, wawancara, validasi lapangan, dan menetapkan tenant."],
    ["Program dan Pendaftaran", "Membuat program, membuka jadwal, dan melihat tahap program yang berubah otomatis."],
    ["Pengguna", "Melihat akun dan menghapus akun yang tidak terkait data program. Akun Super Admin tidak boleh dihapus dari menu ini."],
    ["Pembelajaran Inkubasi", "Mengelola materi, satu bank soal per materi, impor soal, dan pengaturan tes aktif atau nonaktif."],
    ["Pasca-Inkubasi", "Menetapkan fase tenant, membuat rangkaian periode, memeriksa laporan, dan melihat grafik garis."],
    ["Monitoring Rutin", "Sudah dihapus dan tidak tersedia pada navigasi atau route aktif."],
    ["Evaluasi Formal", "Sudah dihapus dan tidak tersedia pada navigasi atau route aktif."],
])


add_paragraph(doc, "5. Panduan Tenant: Profil dan Dokumen", heading_1_style)
add_paragraph(doc, "5.1 Melengkapi Profil Usaha", heading_2_style)
profile_num = restarted_numbering(doc, numbered_num_id)
for item in [
    "Buka dashboard tenant lalu pilih Profil Usaha.",
    "Gunakan Lihat data awal untuk membaca data yang dikirim saat seleksi. Data ini menjadi referensi dan tidak berubah ketika Profil Usaha diperbarui.",
    "Lengkapi tab Identitas Usaha, Produk dan Produksi, Pasar dan Penjualan, serta Legalitas dan Target.",
    "Perhatikan Checklist profil di sisi halaman. Bagian yang belum lengkap menampilkan jumlah terisi dan dapat dipilih untuk menuju isian terkait.",
    "Unggah logo dan foto produk dalam format yang diperbolehkan. Tambahkan nama atau deskripsi produk agar mudah dikenali.",
    "Simpan setiap bagian setelah diperbarui. Profil Usaha digunakan pengelola untuk memahami kondisi usaha terkini, bukan mengganti riwayat seleksi.",
]:
    add_list_item(doc, item, list_prototype, profile_num)

add_paragraph(doc, "5.2 Dokumen Program", heading_2_style)
for item in [
    "Unggah dokumen hanya pada program Anda sendiri, lalu pilih kategori dan penerima yang sesuai.",
    "Dokumen dapat dibuka, diunduh, atau dihapus selama status dan hak akses masih mengizinkan.",
    "Jika unggahan gagal, periksa ukuran, format, koneksi, dan status layanan Google Drive sebelum mencoba kembali.",
]:
    add_list_item(doc, item, list_prototype, bullet_num_id)


add_paragraph(doc, "6. Materi Pembelajaran Masa-Inkubasi", heading_1_style)
add_paragraph(
    doc,
    "Pembelajaran tersedia bagi tenant yang berada pada Masa-Inkubasi. Konten dibagi menjadi Klasikal 1, Klasikal 2, dan Klasikal 3. Setiap materi dapat memiliki pre-test, beberapa video atau sub-bab, dan post-test. Ikuti urutan yang diberikan sistem.",
    normal_style,
)
add_paragraph(doc, "6.1 Urutan Belajar per Materi", heading_2_style)
learning_num = restarted_numbering(doc, numbered_num_id)
for item in [
    "Pilih materi pertama yang terbuka. Materi berikutnya tetap terkunci sampai syarat materi sebelumnya selesai.",
    "Mulai pre-test melalui kartu Uji pengetahuanmu sekarang. Pre-test dilakukan satu kali untuk membuka video; nilainya dicatat sebagai baseline dan tidak menjadi syarat kelulusan.",
    "Buka video pertama, pelajari isinya, lalu pilih Tandai video selesai. Video berikutnya baru terbuka setelah langkah sebelumnya selesai.",
    "Setelah video terakhir selesai, buka post-test pada bagian akhir materi. Penghitung waktu menampilkan sisa waktu dan jawaban yang terisi akan dikirim ketika waktu habis.",
    "Capai nilai lulus dalam jumlah percobaan yang tersedia. Materi berikutnya baru terbuka setelah post-test dinyatakan lulus.",
]:
    add_list_item(doc, item, list_prototype, learning_num)

add_paragraph(doc, "6.2 Status Akses yang Mungkin Terlihat", heading_2_style)
add_table_from_prototype(doc, two_column_prototype, [
    ["Status", "Artinya"],
    ["Aktif", "Tes dapat dimulai jika urutan sebelumnya sudah selesai."],
    ["Nonaktif", "Tes terlihat, tetapi tombol mulai dinonaktifkan sampai Super Admin mengaktifkannya."],
    ["Terkunci", "Ada pre-test, video, post-test, materi, atau klasikal sebelumnya yang belum selesai."],
    ["Selesai", "Progres sudah disimpan server. Muat ulang halaman bila tampilan belum berubah."],
    ["Percobaan habis", "Batas post-test telah tercapai. Hubungi pengelola untuk tindak lanjut; jangan membuat akun baru."],
])


add_paragraph(doc, "7. Laporan Pasca-Inkubasi", heading_1_style)
add_paragraph(
    doc,
    "Menu laporan hanya dapat digunakan setelah Super Admin menetapkan tenant berada pada Pasca-Inkubasi. Admin menentukan rentang pemantauan dan periode pengisian; tenant tidak perlu membuat jadwal sendiri.",
    normal_style,
)
add_paragraph(doc, "7.1 Mengisi dan Mengirim Laporan", heading_2_style)
report_num = restarted_numbering(doc, numbered_num_id)
for item in [
    "Buka Laporan Pasca-Inkubasi dan baca petunjuk periode. Pilih periode berstatus Sedang berjalan atau masih berada sebelum batas kirim.",
    "Pilih Mulai isi laporan. Isi lima indikator utama: omzet, jumlah produksi, satuan produksi, jumlah terjual, dan tenaga kerja aktif.",
    "Tambahkan pencapaian, kendala, kebutuhan pendampingan, dan catatan tambahan agar pengelola memahami perubahan usaha.",
    "Pilih Simpan draf jika data belum lengkap. Anda dapat memperbaruinya selama periode masih terbuka dan laporan belum dikirim.",
    "Periksa kembali angka dan satuannya, lalu pilih Kirim laporan sebelum batas waktu. Laporan terkunci selama menunggu pemeriksaan.",
]:
    add_list_item(doc, item, list_prototype, report_num)

add_table_from_prototype(doc, three_column_prototype, [
    ["Isian", "Format", "Petunjuk"],
    ["Omzet", "Rupiah", "Masukkan total penjualan kotor selama rentang data, tanpa tanda titik atau simbol Rp."],
    ["Jumlah produksi", "Angka", "Masukkan jumlah produk atau layanan yang dihasilkan selama periode."],
    ["Satuan produksi", "Pilihan atau isian", "Gunakan satuan yang paling sesuai, misalnya kotak, kemasan, kg, botol, atau layanan."],
    ["Jumlah terjual", "Angka dengan satuan yang sama", "Gunakan satuan yang sama dengan jumlah produksi agar dapat dibandingkan."],
    ["Tenaga kerja aktif", "Orang", "Masukkan jumlah orang yang aktif bekerja pada akhir periode."],
    ["Pencapaian, kendala, pendampingan", "Teks", "Tulis singkat, spesifik, dan sesuai kejadian dalam periode."],
])

add_paragraph(doc, "7.2 Revisi, Verifikasi, dan Grafik", heading_2_style)
for item in [
    "Menunggu pemeriksaan berarti laporan sudah dikirim dan belum dapat diedit.",
    "Perlu diperbaiki berarti admin mengembalikan laporan. Baca catatan pemeriksa, pilih Perbarui laporan, koreksi data, lalu kirim kembali.",
    "Terverifikasi berarti data sudah diperiksa dan masuk ke riwayat grafik.",
    "Grafik garis membandingkan omzet, produksi dan penjualan, serta tenaga kerja dengan periode sebelumnya. Grafik hanya memakai laporan yang terverifikasi.",
    "Periode Belum dimulai tetap terlihat sebagai informasi, tetapi form belum dapat dibuka. Periode yang dinonaktifkan admin juga tidak dapat diisi.",
]:
    add_list_item(doc, item, list_prototype, bullet_num_id)


add_paragraph(doc, "8. Masalah Umum dan Cara Mengatasinya", heading_1_style)
add_table_from_prototype(doc, three_column_prototype, [
    ["Masalah", "Periksa dulu", "Tindakan"],
    ["Program tidak tampil", "Periode pendaftaran dan status program.", "Hubungi Super Admin untuk memeriksa jadwal."],
    ["Unggah gagal", "Ukuran, format, koneksi, dan status Drive.", "Kompres atau ganti format; coba lagi setelah koneksi stabil."],
    ["Tautan wawancara tidak terbuka", "Alamat tautan dan koneksi internet.", "Salin tautan atau hubungi Super Admin untuk koreksi jadwal."],
    ["Belum menerima jadwal validasi", "Nomor WhatsApp dan panggilan masuk.", "Tunggu pegawai INBIS menghubungi; jadwal tidak diberikan melalui sistem."],
    ["Login Google gagal", "Akun Google, callback, dan konfigurasi OAuth.", "Gunakan login email sementara dan laporkan ke pengelola."],
    ["Menu tenant tidak ada", "Status keputusan akhir dan peran akun.", "Buka kembali halaman sukses atau hubungi Super Admin."],
    ["Checklist profil masih tersisa", "Bagian dengan angka belum penuh, misalnya 1/2.", "Pilih bagian tersebut dan lengkapi isian yang ditandai."],
    ["Video materi tidak terputar", "Tautan satu file dan izin berbagi Google Drive.", "Minta pengelola memperbaiki tautan atau izin file."],
    ["Pre-test atau post-test tidak dapat dimulai", "Status tes aktif dan syarat materi sebelumnya.", "Selesaikan bagian sebelumnya atau minta Super Admin memeriksa Pengaturan Tes."],
    ["Materi berikutnya terkunci", "Pre-test, seluruh video, nilai post-test, dan sisa percobaan.", "Selesaikan urutan yang belum terpenuhi; hubungi pengelola jika progres tidak tersimpan."],
    ["Waktu tes habis", "Status percobaan dan hasil terakhir.", "Sistem mengirim jawaban yang telah terisi. Mulai kembali hanya bila percobaan masih tersedia."],
    ["Menu laporan tidak tersedia", "Fase tenant saat ini.", "Menu aktif setelah Super Admin menerapkan fase Pasca-Inkubasi."],
    ["Periode laporan tidak dapat dibuka", "Tanggal mulai, batas kirim, dan status aktif.", "Pilih periode yang sedang dibuka atau hubungi Super Admin bila jadwal tidak sesuai."],
    ["Laporan tidak dapat dikirim", "Lima indikator utama dan status laporan.", "Lengkapi omzet, produksi, satuan, terjual, dan tenaga kerja; simpan lalu kirim kembali."],
    ["Grafik belum menampilkan laporan", "Status verifikasi dan jumlah laporan.", "Tunggu admin memverifikasi. Perbandingan terlihat setelah ada laporan terverifikasi antarperiode."],
])
add_paragraph(
    doc,
    "Jika masalah tidak terselesaikan, catat halaman, langkah yang dilakukan, waktu kejadian, serta pesan kesalahan yang muncul, lalu laporkan kepada Super Admin. Jangan menyertakan password, kode reset, atau data pribadi yang tidak diperlukan.",
    normal_style,
)

OUTPUT.parent.mkdir(parents=True, exist_ok=True)
doc.save(OUTPUT)
print(OUTPUT)
