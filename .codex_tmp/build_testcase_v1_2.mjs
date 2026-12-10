import fs from "node:fs/promises";
import {
  FileBlob,
  SpreadsheetFile,
} from "file:///C:/Program%20Files/WindowsApps/OpenAI.CodexPrimaryRuntime.v26-1208-852-0_26.1208.852.0_x64__3k8sg7r9htsxt/dependencies/node/node_modules/@oai/artifact-tool/dist/artifact_tool.mjs";

const inputPath = "C:/Users/ASUS/Downloads/INBIS-TST-001_Test_Case_dan_Hasil_Uji_v1_1.xlsx";
const outputDir = "C:/Users/ASUS/.codex/visualizations/2026/11/25/01a21054-b479-7963-984e-e505f20e5e08/outputs/01a21054-b479-7963-984e-e505f20e5e08";
const outputPath = `${outputDir}/INBIS-TST-001_Test_Case_dan_Hasil_Uji_v1_2.xlsx`;

const input = await FileBlob.load(inputPath);
const workbook = await SpreadsheetFile.importXlsx(input);
const info = workbook.worksheets.getItem("Informasi");
const cases = workbook.worksheets.getItem("Test Cases");

info.getRange("B5").values = [["1.2"]];
info.getRange("B7").values = [[new Date(Date.UTC(2026, 11, 10))]];
info.getRange("A19:B19").values = [[
  "1.2",
  "Menyesuaikan validasi lapangan tanpa penjadwalan admin; menambahkan pengujian tahapan otomatis program, pembukaan ulang pendaftaran, pembatasan akses calon tenant, dan transisi User menjadi Tenant.",
]];
cases.getRange("A2").values = [["Kode INBIS-TST-001  |  Versi 1.2  |  Aturan pengisian ada di tab Informasi, daftar pilihan di tab Referensi"]];

cases.getRange("A6:M6").values = [[
  "TC-ADM-002", "Manajemen Program", "Super Admin membuat program inkubasi baru dengan tahap awal Pra-Kewirausahaan", "Super Admin",
  "Login sebagai Super Admin; berada di halaman /kelola-program; data tahap Pra-Kewirausahaan tersedia",
  "1. Klik tombol Tambah Program Baru\n2. Isi Nama Program\n3. Isi Deskripsi\n4. Pilih Tanggal Pelaksanaan\n5. Klik Simpan Program Baru",
  "Nama: Inkubasi Startup Digital 2027\nDeskripsi: Program percepatan UMKM digital\nTanggal: 10/12/2026",
  "Program tersimpan dan tampil di Daftar Program Inkubasi. Sistem otomatis menetapkan tahap Pra-Kewirausahaan tanpa checkbox atau pilihan tahap manual.",
  "Belum diuji", "", "", null, "",
]];

cases.getRange("A58:M58").values = [[
  "TC-UI-001", "Tampilan & Kemudahan Penggunaan", "Progres seleksi terbaca jelas pada desktop dan seluler tanpa informasi validasi lapangan yang tidak digunakan", "User",
  "Login sebagai User; pendaftaran INK-2027-001 memiliki progres seleksi dan jadwal wawancara",
  "1. Buka halaman progres seleksi pada resolusi desktop 1366x768\n2. Ulangi pada resolusi seluler 375x812\n3. Periksa indikator empat tahap, tautan wawancara, status validasi usaha, dan tombol aksi",
  "Viewport: Desktop 1366x768\nViewport: Mobile 375x812",
  "Empat tahap seleksi terbaca tanpa terpotong, tautan wawancara mudah dikenali, dan tahap Validasi usaha hanya menampilkan status serta catatan hasil tanpa jadwal atau tautan peta dari Super Admin.",
  "Belum diuji", "", "", null, "",
]];

const revisedFieldCases = [
  [
    "TC-FIELD-001", "Validasi Usaha", "Halaman validasi lapangan Super Admin tidak memuat form tanggal, waktu, atau lokasi kunjungan", "Super Admin",
    "Login sebagai Super Admin; pendaftar INK-2027-001 sudah lulus wawancara dan berada di tahap Validasi usaha",
    "1. Buka detail tahap Validasi usaha INK-2027-001\n2. Periksa informasi usaha, kontak pendaftar, dan kontrol keputusan\n3. Pastikan tidak ada field tanggal, waktu, lokasi, atau tombol kirim jadwal",
    "Kode: INK-2027-001\nKoordinasi kunjungan dilakukan melalui telepon/WhatsApp",
    "Halaman menampilkan profil usaha, kontak pendaftar, pilihan hasil validasi, dan catatan. Form penjadwalan, tanggal, waktu, serta lokasi tidak tersedia pada sisi Super Admin.",
    "Belum diuji", "", "", null, "",
  ],
  [
    "TC-FIELD-002", "Validasi Usaha", "Super Admin meluluskan validasi lapangan dengan catatan hasil kunjungan", "Super Admin",
    "Login sebagai Super Admin; kunjungan lapangan telah dikoordinasikan di luar sistem dan pendaftar berada di tahap Validasi usaha",
    "1. Buka detail Validasi usaha INK-2027-001\n2. Pilih keputusan Lolos Validasi Lapangan\n3. Isi catatan hasil kunjungan\n4. Klik Simpan Keputusan",
    "Keputusan: Lolos Validasi Lapangan\nCatatan: Lokasi, proses produksi, dan dokumen usaha telah diverifikasi.",
    "Keputusan dan catatan tersimpan, tahap Validasi usaha berstatus lulus, riwayat aktivitas bertambah, dan proses berpindah ke tahap Penetapan tenant.",
    "Belum diuji", "", "", null, "",
  ],
  [
    "TC-FIELD-003", "Validasi Usaha", "Catatan hasil wajib diisi sebelum keputusan validasi lapangan disimpan", "Super Admin",
    "Login sebagai Super Admin; detail Validasi usaha INK-2027-001 terbuka",
    "1. Pilih keputusan Lolos atau Tidak Lolos Validasi Lapangan\n2. Biarkan catatan hasil kosong\n3. Klik Simpan Keputusan",
    "Keputusan: Lolos Validasi Lapangan\nCatatan: (kosong)",
    "Sistem menolak penyimpanan, menampilkan pesan bahwa catatan hasil wajib diisi, serta tidak mengubah tahap dan status pendaftaran.",
    "Belum diuji", "", "", null, "",
  ],
  [
    "TC-FIELD-004", "Validasi Usaha", "Super Admin menyatakan usaha tidak lolos validasi lapangan dengan alasan yang jelas", "Super Admin",
    "Login sebagai Super Admin; pendaftar INK-2027-001 berada di tahap Validasi usaha",
    "1. Buka detail Validasi usaha\n2. Pilih Tidak Lolos Validasi Lapangan\n3. Isi alasan hasil kunjungan\n4. Klik Simpan Keputusan",
    "Keputusan: Tidak Lolos Validasi Lapangan\nAlasan: Lokasi produksi dan dokumen legalitas belum memenuhi hasil verifikasi.",
    "Keputusan ditolak dan alasannya tersimpan, proses seleksi dihentikan, dan riwayat aktivitas mencatat hasil validasi lapangan.",
    "Belum diuji", "", "", null, "",
  ],
  [
    "TC-FIELD-005", "Validasi Usaha", "User melihat hasil dan catatan validasi lapangan tanpa informasi jadwal dari sistem", "User",
    "Super Admin telah menyimpan keputusan Validasi usaha beserta catatan; Login sebagai User pemilik INK-2027-001",
    "1. Buka menu Pendaftaran Saya\n2. Pilih detail INK-2027-001\n3. Periksa tahap Validasi usaha dan riwayat aktivitas",
    "Kode: INK-2027-001\nCatatan hasil: Lokasi, proses produksi, dan dokumen usaha telah diverifikasi.",
    "User melihat status dan catatan hasil validasi dengan jelas. Halaman tidak menampilkan jadwal yang dibuat oleh sistem karena koordinasi kunjungan dilakukan melalui telepon/WhatsApp.",
    "Belum diuji", "", "", null, "",
  ],
  [
    "TC-FIELD-006", "Validasi Usaha", "Usaha yang tidak lolos validasi lapangan tidak dapat melanjutkan ke penetapan tenant", "User",
    "Super Admin telah menyimpan keputusan Tidak Lolos Validasi Lapangan dengan alasan valid",
    "1. Login sebagai User dan buka progres pendaftaran INK-2027-001\n2. Periksa keputusan dan alasan penolakan\n3. Coba akses tahap Penetapan tenant melalui tampilan atau URL langsung",
    "Alasan: Lokasi produksi dan dokumen legalitas belum memenuhi hasil verifikasi.",
    "User melihat keputusan dan alasan penolakan, tahap Penetapan tenant tetap terkunci, akses langsung ditolak, dan akun tetap berstatus User.",
    "Belum diuji", "", "", null, "",
  ],
];

cases.getRange("A43:M48").values = revisedFieldCases;

const appendedCases = [
  [
    "TC-ADM-004", "Manajemen Program", "Tahapan program tidak dapat diubah manual melalui formulir tambah atau edit program", "Super Admin",
    "Login sebagai Super Admin; halaman tambah atau edit program terbuka",
    "1. Buka formulir Tambah Program Baru\n2. Buka formulir Edit pada program yang sudah ada\n3. Periksa seluruh field yang tersedia",
    "Program: Inkubasi Startup Digital 2027",
    "Form tidak menampilkan checkbox Pra-kewirausahaan maupun pilihan Tahap Program yang dapat diubah. Tahapan dikelola otomatis oleh sistem.",
    "Belum diuji", "", "", null, "",
  ],
  [
    "TC-ADM-005", "Manajemen Program", "Jadwal pendaftaran aktif menempatkan program pada tahap Pra-Kewirausahaan", "Super Admin",
    "Login sebagai Super Admin; program tersedia dan belum memiliki jadwal aktif",
    "1. Buka Atur Waktu Pendaftaran\n2. Pilih program\n3. Isi waktu buka dan tutup yang masih aktif\n4. Klik Buka Pendaftaran\n5. Periksa tahapan program",
    "Mulai: 10/12/2026 08.00 WIB\nTutup: 20/12/2026 23.59 WIB",
    "Jadwal berstatus Dibuka, program otomatis berstatus Pra-Kewirausahaan, dan pendaftaran dapat diakses oleh User yang memenuhi syarat.",
    "Belum diuji", "", "", null, "",
  ],
  [
    "TC-ADM-006", "Manajemen Program", "Berakhirnya jadwal pendaftaran otomatis memindahkan program ke tahap Pra-Inkubasi", "Super Admin",
    "Program memiliki jadwal pendaftaran aktif dan waktu tutup telah terlewati",
    "1. Jalankan sinkronisasi tahapan atau buka halaman yang memicu sinkronisasi setelah waktu tutup\n2. Periksa status jadwal\n3. Periksa tahapan program dan daftar pendaftar",
    "Waktu tutup: lebih kecil atau sama dengan waktu saat ini",
    "Jadwal otomatis berstatus Ditutup, program berubah dari Pra-Kewirausahaan menjadi Pra-Inkubasi, pendaftaran baru ditolak, dan proses seleksi calon tenant dapat dilanjutkan.",
    "Belum diuji", "", "", null, "",
  ],
  [
    "TC-ADM-007", "Manajemen Program", "Program yang sama dapat dibuka kembali tanpa terhalang tahapan sebelumnya", "Super Admin",
    "Program pernah ditutup dan masih berada pada Pra-Inkubasi; tersedia User yang belum menjadi tenant",
    "1. Buat jadwal pendaftaran baru untuk program yang sama\n2. Pastikan waktu jadwal aktif\n3. Periksa tahapan program\n4. Login sebagai User baru dan buka daftar program",
    "Program: Inkubasi Startup Digital 2027\nJadwal: periode pendaftaran baru",
    "Program kembali berstatus Pra-Kewirausahaan selama jadwal aktif dan muncul sebagai program yang dapat didaftarkan oleh User yang memenuhi syarat.",
    "Belum diuji", "", "", null, "",
  ],
  [
    "TC-REG-015", "Pengiriman Pendaftaran", "Calon tenant dalam proses seleksi melihat tahapan peserta sebagai Pra-Inkubasi tanpa informasi ganda", "User",
    "Login sebagai User; pendaftaran sudah dikirim dan belum memiliki keputusan akhir",
    "1. Buka Pendaftaran Saya\n2. Pilih detail progres pendaftaran\n3. Periksa judul tahapan peserta dan ringkasan status seleksi",
    "Status pendaftaran: in_review\nTahap peserta: Pra-Inkubasi",
    "Halaman menampilkan satu informasi utama bahwa peserta berada pada Pra-Inkubasi atau Seleksi Calon Tenant. Ringkasan progres tetap tersedia tanpa mengulang informasi tahapan yang sama.",
    "Belum diuji", "", "", null, "",
  ],
  [
    "TC-ACCESS-005", "Hak Akses & Konsistensi", "User yang masih dalam seleksi tidak dapat membuka dashboard tenant dan materi inkubasi", "User",
    "Login sebagai User; pendaftaran masih berada pada salah satu tahap seleksi dan belum diterima",
    "1. Periksa navigasi utama\n2. Coba buka /tenant-dashboard secara langsung\n3. Coba buka halaman Materi Inkubasi atau URL pembelajaran secara langsung",
    "Role: User\nStatus pendaftaran: in_review atau awaiting_final",
    "Menu Dashboard Tenant dan Materi Inkubasi tidak ditampilkan. Akses URL langsung ditolak dengan 403 atau diarahkan ke halaman yang sesuai, tanpa membocorkan isi tenant.",
    "Belum diuji", "", "", null, "",
  ],
  [
    "TC-FINAL-006", "Penetapan Tenant", "Keputusan akhir diterima ditolak jika tiga tahap seleksi belum seluruhnya lulus", "Super Admin",
    "Login sebagai Super Admin; minimal satu dari tahap Kelengkapan berkas, Wawancara, atau Validasi usaha belum lulus",
    "1. Buka detail pendaftar\n2. Coba simpan keputusan Ditetapkan sebagai tenant\n3. Periksa status User dan data tenant",
    "Tahap lulus: kurang dari 3\nKeputusan: Ditetapkan sebagai tenant",
    "Sistem menolak keputusan akhir, menampilkan pesan bahwa tiga tahap harus lulus, mempertahankan role User, dan tidak membuat data tenant.",
    "Belum diuji", "", "", null, "",
  ],
  [
    "TC-FINAL-007", "Penetapan Tenant", "Peserta yang diterima langsung masuk Masa-Inkubasi meskipun peserta lain masih diseleksi", "Super Admin",
    "Dua pendaftar mengikuti program yang sama; pendaftar pertama telah lulus tiga tahap, pendaftar kedua masih diseleksi",
    "1. Tetapkan pendaftar pertama sebagai tenant\n2. Periksa tahapan peserta pertama\n3. Periksa tahapan program\n4. Periksa status pendaftar kedua",
    "Pendaftar 1: accepted\nPendaftar 2: in_review",
    "Pendaftar pertama memperoleh role Tenant dan tahap peserta Masa-Inkubasi. Program tetap Pra-Inkubasi karena masih ada pendaftar yang belum selesai, dan pendaftar kedua tetap melanjutkan seleksi.",
    "Belum diuji", "", "", null, "",
  ],
  [
    "TC-FINAL-008", "Penetapan Tenant", "Penerimaan peserta membuat satu data tenant, menyalin data usaha, dan mengaktifkan akses tenant", "Super Admin",
    "Pendaftar INK-2027-001 telah lulus tiga tahap dan siap menerima keputusan akhir",
    "1. Simpan keputusan Ditetapkan sebagai tenant\n2. Periksa role akun\n3. Periksa data tenant yang terbentuk\n4. Login sebagai akun tersebut dan buka dashboard serta Materi Inkubasi\n5. Coba kirim ulang keputusan yang sama",
    "Usaha: CV Bika Ambon Medan Jaya\nJenis produk: Makanan dan Minuman",
    "Role berubah menjadi Tenant, tepat satu data tenant terbentuk dengan program dan data usaha yang benar, tahap peserta menjadi Masa-Inkubasi, dashboard serta materi dapat dibuka, dan keputusan ulang tidak membuat tenant ganda.",
    "Belum diuji", "", "", null, "",
  ],
  [
    "TC-FINAL-009", "Penetapan Tenant", "Program berpindah ke Masa-Inkubasi setelah seluruh pendaftar selesai diputuskan", "Super Admin",
    "Jadwal pendaftaran telah ditutup; minimal satu peserta diterima; seluruh pendaftar lain sudah diterima atau ditolak",
    "1. Simpan keputusan akhir untuk pendaftar terakhir\n2. Jalankan sinkronisasi tahapan atau muat ulang halaman manajemen program\n3. Periksa tahapan program dan tenant yang diterima",
    "Status seluruh pendaftar: accepted atau rejected",
    "Program otomatis berubah dari Pra-Inkubasi menjadi Masa-Inkubasi. Tenant yang diterima tetap berada pada Masa-Inkubasi dan pendaftar yang ditolak tetap berstatus User.",
    "Belum diuji", "", "", null, "",
  ],
];

for (let index = 0; index < appendedCases.length; index += 1) {
  const rowNumber = 62 + index;
  const target = cases.getRange(`A${rowNumber}:M${rowNumber}`);
  target.copyFrom(cases.getRange("A61:M61"), "all");
  target.values = [appendedCases[index]];
}

cases.getRange("A43:M48").format.autofitRows();
cases.getRange("A62:M71").format.autofitRows();
workbook.recalculate();

const keyCheck = await workbook.inspect({
  kind: "table",
  sheetId: "Test Cases",
  range: "A43:M71",
  include: "values,formulas",
  tableMaxRows: 40,
  tableMaxCols: 13,
  tableMaxCellChars: 300,
  maxChars: 50000,
});
const summaryCheck = await workbook.inspect({
  kind: "table",
  sheetId: "Ringkasan",
  range: "A3:G24",
  include: "values,formulas",
  tableMaxRows: 30,
  tableMaxCols: 10,
  maxChars: 20000,
});
const errors = await workbook.inspect({
  kind: "match",
  searchTerm: "#REF!|#DIV/0!|#VALUE!|#NAME\\?|#N/A|#NUM!|#NULL!|#SPILL!|#CALC!",
  options: { useRegex: true, maxResults: 300 },
  summary: "final formula error scan",
});

await fs.mkdir(outputDir, { recursive: true });
const output = await SpreadsheetFile.exportXlsx(workbook);
await output.save(outputPath);
await fs.writeFile(`${outputDir}/v1_2_key_check.ndjson`, keyCheck.ndjson, "utf8");
await fs.writeFile(`${outputDir}/v1_2_summary_check.ndjson`, summaryCheck.ndjson, "utf8");
await fs.writeFile(`${outputDir}/v1_2_formula_errors.ndjson`, errors.ndjson, "utf8");
console.log(JSON.stringify({ outputPath, keyCheck: keyCheck.ndjson, summaryCheck: summaryCheck.ndjson, errors: errors.ndjson }, null, 2));
