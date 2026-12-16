import fs from "node:fs/promises";
import { FileBlob, SpreadsheetFile } from "@oai/artifact-tool";

const sourcePath = "C:/Users/ASUS/Downloads/dokumen inbis/INBIS-TST-001_Test_Case_dan_Hasil_Uji_v1_2.xlsx";
const outputDir = "D:/Belajar/BDI/inkubis-main/outputs/01a27da9-1680-7c23-87a0-7179d73386b8";
const outputPath = `${outputDir}/INBIS-TST-001_Test_Case_dan_Hasil_Uji_v1_3.xlsx`;
const testDate = new Date(2026, 11, 16);
const tester = "Codex (uji otomatis)";

const workbook = await SpreadsheetFile.importXlsx(await FileBlob.load(sourcePath));
const testCases = workbook.worksheets.getItem("Test Cases");
const summary = workbook.worksheets.getItem("Ringkasan");
const information = workbook.worksheets.getItem("Informasi");
const references = workbook.worksheets.getItem("Referensi");

const coveredCases = new Map([
  [6, "Pass. Cakupan test_inkubis_flow: program baru otomatis memperoleh tahap Pra-Kewirausahaan."],
  [43, "Pass. Cakupan SelectionFlowTest: keputusan validasi usaha diproses tanpa penjadwalan lapangan tambahan."],
  [44, "Pass. Cakupan SelectionFlowTest: validasi usaha lulus menyimpan catatan dan meneruskan alur seleksi."],
  [45, "Pass. Cakupan SelectionFlowTest: validasi tahap menolak data keputusan yang tidak memenuhi aturan."],
  [46, "Pass. Cakupan SelectionFlowTest: keputusan tahap yang tidak lulus menghentikan kelanjutan seleksi."],
  [47, "Pass. Cakupan SelectionFlowTest: pemilik pendaftaran dapat melihat progres dan catatan tahapnya."],
  [48, "Pass. Cakupan SelectionFlowTest: keputusan tidak lulus mencegah penetapan akhir tenant."],
  [62, "Pass. Cakupan test_inkubis_flow: tambah dan edit program tidak mengubah tahap program secara manual."],
  [63, "Pass. Cakupan test_inkubis_flow: jadwal aktif membuka pendaftaran pada tahap Pra-Kewirausahaan."],
  [64, "Pass. Cakupan test_inkubis_flow: jadwal berakhir menutup pendaftaran dan memindahkan program ke Pra-Inkubasi."],
  [65, "Pass. Cakupan test_inkubis_flow: program Pra-Inkubasi dapat membuka pendaftaran kembali dan kembali ke Pra-Kewirausahaan."],
  [66, "Pass. Cakupan alur seleksi: pendaftaran aktif tetap berada pada alur Pra-Inkubasi sebelum keputusan akhir."],
  [67, "Pass. Cakupan SelectionFlowTest: calon tenant belum diterima tidak memperoleh akses dashboard tenant."],
  [68, "Pass. Cakupan SelectionFlowTest: keputusan akhir diterima ditolak hingga tiga tahap seleksi lulus."],
  [69, "Pass. Cakupan SelectionFlowTest: tenant yang diterima masuk Masa-Inkubasi saat peserta lain masih diseleksi."],
  [70, "Pass. Cakupan SelectionFlowTest: penerimaan membuat tepat satu tenant dan membuka akses tenant."],
  [71, "Pass. Cakupan SelectionFlowTest: program memasuki Masa-Inkubasi setelah seluruh pendaftar selesai diputuskan."],
]);

for (const [row, note] of coveredCases) {
  testCases.getRange(`I${row}`).copyFrom(testCases.getRange("I4"), "all");
  testCases.getRange(`I${row}:M${row}`).values = [["Pass", note, null, testDate, tester]];
}

testCases.getRange("I58:M58").values = [[
  "Blocked",
  "Belum dapat diverifikasi secara visual pada halaman progres seleksi di viewport desktop dan seluler karena data seleksi dummy tidak tersedia pada lingkungan lokal.",
  null,
  testDate,
  tester,
]];
testCases.getRange("I58").format = {
  fill: "#FFF2CC",
  font: { name: "Arial", size: 10, color: "#7F6000" },
  horizontalAlignment: "center",
  verticalAlignment: "center",
  wrapText: true,
  borders: { preset: "all", style: "thin" },
};

const addedCases = [
  ["TC-LEARN-001", "Pembelajaran Inkubasi", "Kurikulum tahap inkubasi dibuat konsisten dan tidak menggandakan data saat seeder dijalankan ulang", "Super Admin", "Login sebagai Super Admin; database pengujian tersedia", "1. Jalankan seeder kurikulum dua kali\n2. Periksa materi dan submateri tiap tahap", "Seeder kurikulum", "Setiap tahap memiliki struktur materi dan submateri yang lengkap tanpa duplikasi data.", "Pass. LearningContentTest menegaskan seeder idempoten dan submateri tersedia pada setiap tahap."],
  ["TC-LEARN-002", "Pembelajaran Inkubasi", "Hanya Super Admin dapat mengelola materi dan submateri inkubasi", "Super Admin", "Tersedia akun Super Admin dan Tenant", "1. Buka Kelola Materi sebagai Super Admin\n2. Coba akses halaman sama sebagai Tenant", "Role: Super Admin dan Tenant", "Super Admin dapat mengelola konten. Tenant tidak dapat mengakses fungsi pengelolaan.", "Pass. LearningContentTest memverifikasi pembatasan akses pengelolaan materi."],
  ["TC-LEARN-003", "Pembelajaran Inkubasi", "Materi dan submateri draft hanya terlihat untuk admin", "Super Admin", "Login sebagai Super Admin; tersedia materi draft", "1. Tambahkan materi atau submateri sebagai draft\n2. Periksa sebagai Super Admin\n3. Periksa sebagai Tenant", "Status: draft", "Draft terlihat pada pengelolaan admin dan tidak muncul untuk pembaca/Tenant.", "Pass. LearningContentTest memverifikasi pembuatan draft dan penyembunyian dari pembaca."],
  ["TC-LEARN-004", "Pembelajaran Inkubasi", "Submateri menerima tautan video Drive yang valid dan publikasi mensyaratkan video", "Super Admin", "Login sebagai Super Admin; tersedia submateri", "1. Masukkan satu atau beberapa tautan video\n2. Publikasikan submateri\n3. Coba publikasi tanpa video valid", "Tautan Google Drive valid dan tidak valid", "Tautan video dinormalisasi. Publikasi tanpa video valid ditolak.", "Pass. LearningContentTest memverifikasi normalisasi video dan aturan publikasi."],
  ["TC-LEARN-005", "Pembelajaran Inkubasi", "Urutan materi tetap rapat setelah pemindahan atau penghapusan", "Super Admin", "Login sebagai Super Admin; tersedia beberapa materi atau submateri", "1. Pindahkan urutan materi/submateri\n2. Hapus satu item\n3. Periksa urutan pembaca", "Urutan awal 1 sampai 3", "Urutan tersusun kembali tanpa nomor kosong dan pembaca mempertahankan nomor klasik yang tersimpan.", "Pass. LearningContentTest memverifikasi urutan kompak setelah pindah atau hapus."],
  ["TC-ASSM-001", "Evaluasi Pembelajaran", "Super Admin mengelola bank soal dan pengaturan tes pembelajaran", "Super Admin", "Login sebagai Super Admin; materi pembelajaran tersedia", "1. Buka Bank Soal\n2. Tambahkan atau ubah soal\n3. Aktifkan pengaturan tes", "Bank soal dan jumlah pertanyaan", "Bank soal tersimpan dan pengaturan tes aktif dapat digunakan oleh peserta.", "Pass. LearningAssessmentTest memverifikasi pengelolaan bank soal dan pengaturan tes."],
  ["TC-ASSM-002", "Evaluasi Pembelajaran", "Template Word soal dapat dipratinjau dan diimpor", "Super Admin", "Login sebagai Super Admin; file template soal valid tersedia", "1. Unduh atau buka template soal\n2. Unggah untuk pratinjau\n3. Konfirmasi impor", "Dokumen Word template soal", "Pratinjau menampilkan data soal yang dapat diimpor dan soal tersimpan setelah konfirmasi.", "Pass. LearningAssessmentTest memverifikasi pratinjau dan impor template Word."],
  ["TC-ASSM-003", "Evaluasi Pembelajaran", "Tenant menyelesaikan pretest, materi, dan posttest sesuai urutan", "Tenant", "Login sebagai Tenant; materi dan pengaturan tes aktif", "1. Buka pembelajaran tahap inkubasi\n2. Coba akses tahap setelahnya lebih awal\n3. Selesaikan pretest, materi, lalu posttest", "Progress tenant", "Tahap berikutnya terkunci sampai tahap sebelumnya selesai dan progres tersimpan berurutan.", "Pass. LearningProgressFlowTest memverifikasi urutan pretest, pelajaran, dan posttest."],
  ["TC-POST-001", "Pelaporan Pasca Inkubasi", "Admin membuat periode laporan dan halaman tenant terkunci sebelum Pasca-Inkubasi", "Super Admin", "Tersedia tenant pada tahap sebelum dan sesudah Pasca-Inkubasi", "1. Buat periode laporan\n2. Buka halaman laporan sebagai tenant sebelum tahap Pasca-Inkubasi\n3. Ulangi setelah tahap Pasca-Inkubasi", "Tahap tenant dan periode laporan", "Periode tersimpan. Laporan hanya dapat diakses tenant pada tahap Pasca-Inkubasi.", "Pass. PostIncubationReportingTest memverifikasi pembuatan periode dan penguncian akses."],
  ["TC-POST-002", "Pelaporan Pasca Inkubasi", "Admin membuat jadwal laporan triwulanan berulang selama dua tahun", "Super Admin", "Login sebagai Super Admin", "1. Buat periode berulang triwulanan\n2. Periksa periode yang terbentuk", "Rentang dua tahun", "Sistem membentuk seluruh periode triwulanan pada rentang yang diminta.", "Pass. PostIncubationReportingTest memverifikasi jadwal triwulanan selama dua tahun."],
  ["TC-POST-003", "Pelaporan Pasca Inkubasi", "Laporan pasca-inkubasi bergerak dari draft ke revisi lalu terverifikasi", "Tenant", "Tenant berada pada tahap Pasca-Inkubasi; periode laporan tersedia", "1. Simpan laporan sebagai draft\n2. Kirim laporan\n3. Admin meminta revisi\n4. Kirim ulang dan verifikasi", "Isi laporan dan catatan revisi", "Status berpindah sesuai alur dan data grafik terverifikasi setelah review admin.", "Pass. PostIncubationReportingTest memverifikasi alur draft, revisi, dan grafik terverifikasi."],
  ["TC-POST-004", "Pelaporan Pasca Inkubasi", "Admin menetapkan tanggal efektif transisi tenant ke Pasca-Inkubasi", "Super Admin", "Login sebagai Super Admin; tenant aktif tersedia", "1. Jadwalkan transisi dengan tanggal efektif\n2. Jalankan sinkronisasi pada tanggal efektif\n3. Periksa tahap tenant", "Tanggal efektif transisi", "Tenant berpindah ke tahap Pasca-Inkubasi pada tanggal efektif yang ditetapkan.", "Pass. PostIncubationReportingTest memverifikasi penerapan keputusan transisi berdasarkan tanggal efektif."],
  ["TC-POST-005", "Pelaporan Pasca Inkubasi", "Admin membatalkan transisi tenant yang belum berlaku", "Super Admin", "Login sebagai Super Admin; terdapat transisi masa depan", "1. Buka transisi terjadwal\n2. Batalkan transisi\n3. Periksa tahap tenant dan jadwal", "Transisi masa depan", "Jadwal transisi dibatalkan dan tahap tenant tidak berubah.", "Pass. PostIncubationReportingTest memverifikasi pembatalan transisi masa depan."],
];

for (let offset = 0; offset < addedCases.length; offset += 1) {
  const row = 72 + offset;
  const [id, module, title, role, prerequisite, steps, data, expected, note] = addedCases[offset];
  testCases.getRange(`A${row}:M${row}`).copyFrom(testCases.getRange("A4:M4"), "all");
  testCases.getRange(`A${row}:M${row}`).values = [[
    id, module, title, role, prerequisite, steps, data, expected, "Pass", note, null, testDate, tester,
  ]];
}

testCases.dataValidations.add({ range: "B72:B84", rule: { type: "list", formula1: "=Referensi!$A$4:$A$18" } });
testCases.dataValidations.add({ range: "D72:D84", rule: { type: "list", formula1: "=Referensi!$C$4:$C$6" } });
testCases.dataValidations.add({ range: "I72:I84", rule: { type: "list", formula1: "=Referensi!$E$4:$E$7" } });

references.getRange("A16:J18").copyFrom(references.getRange("A15:J15"), "all");
references.getRange("A16:A18").values = [["Pembelajaran Inkubasi"], ["Evaluasi Pembelajaran"], ["Pelaporan Pasca Inkubasi"]];

summary.getRange("A19:G27").copyFrom(summary.getRange("A16:G24"), "all");
summary.getRange("A16:G18").copyFrom(summary.getRange("A15:G15"), "all");
for (let row = 16; row <= 18; row += 1) {
  summary.getRange(`A${row}:G${row}`).formulas = [[
    `=Referensi!A${row}`,
    `=COUNTIF('Test Cases'!$B$4:$B$500,$A${row})`,
    `=COUNTIFS('Test Cases'!$B$4:$B$500,$A${row},'Test Cases'!$I$4:$I$500,C$3)`,
    `=COUNTIFS('Test Cases'!$B$4:$B$500,$A${row},'Test Cases'!$I$4:$I$500,D$3)`,
    `=COUNTIFS('Test Cases'!$B$4:$B$500,$A${row},'Test Cases'!$I$4:$I$500,E$3)`,
    `=COUNTIFS('Test Cases'!$B$4:$B$500,$A${row},'Test Cases'!$I$4:$I$500,F$3)`,
    `=IFERROR(C${row}/B${row},"n.a.")`,
  ]];
}
summary.getRange("A19:G19").formulas = [["", "=SUM(B4:B18)", "=SUM(C4:C18)", "=SUM(D4:D18)", "=SUM(E4:E18)", "=SUM(F4:F18)", "=IFERROR(C19/B19,\"n.a.\")"]];
summary.getRange("B22").copyFrom(summary.getRange("B23"), "all");
summary.getRange("B22").formulas = [["=COUNTA('Test Cases'!$A$4:$A$500)"]];
summary.getRange("A23:G23").formulas = [["", "=B22-B19", "", "", "", "", ""]];
summary.getRange("A24:G24").formulas = [["", "=B19-SUM(C19:F19)", "", "", "", "", ""]];

information.getRange("A20:B31").copyFrom(information.getRange("A19:B30"), "all");
information.getRange("B5:B12").values = [["1.3"], ["Hasil uji otomatis"], [testDate], ["Balai Diklat Industri Medan (BDI Medan)"], ["Syahli Kurniawan"], ["ed0ba2b"], ["Lokal: PHP 8.2, Laravel 12, SQLite in-memory; Chrome headless"], ["Codex (uji otomatis), 16/12/2026"]];
information.getRange("A20:B20").values = [["1.3", "Menambahkan cakupan pembelajaran, evaluasi pembelajaran, dan pelaporan pasca-inkubasi; mencatat hasil 98 test otomatis dan smoke test browser lokal."]];
testCases.getRange("A2").values = [["Kode INBIS-TST-001  |  Versi 1.3  |  Aturan pengisian ada di tab Informasi, daftar pilihan di tab Referensi"]];

workbook.recalculate();
await fs.mkdir(outputDir, { recursive: true });
const output = await SpreadsheetFile.exportXlsx(workbook);
await output.save(outputPath);
console.log(outputPath);
