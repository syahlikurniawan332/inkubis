# Panduan Proyek Inkubis

Diperbarui 29 Oktober 2026 berdasarkan kode dan pengujian lokal.

## Kondisi aplikasi

Alur pendaftaran, keputusan admin, pembentukan tenant, profil usaha, dan dokumen sudah terhubung. Data operasional tidak lagi menggunakan contoh statis. Konfigurasi Google Drive lokal masih kosong; operasi berkas Drive dan pembuatan folder program belum dapat dipakai dengan layanan asli sebelum konfigurasi tersedia.

## Alur penggunaan

1. Admin menambah program melalui **Manajemen Program**, memilih tahap, lalu mengatur jadwal pendaftaran. Pembuatan folder program memakai Google Drive.
2. Pengunjung membuat akun atau login. Akun baru berperan sebagai pengguna biasa.
3. Pengguna mengisi pendaftaran pada jadwal yang sedang dibuka. Data usaha, kontak, dokumen, akun, program, dan jadwal disimpan. Satu akun hanya dapat mendaftar sekali pada jadwal yang sama.
4. Pengguna melihat status melalui **Pendaftaran Saya** di halaman depan. Status diperbarui ketika halaman dimuat ulang atau dikunjungi kembali.
5. Admin membuka **Dashboard → Pendaftaran → Lihat Rincian**, membaca data, mengunduh dokumen, lalu menerima atau menolak. Penolakan harus menyertakan alasan.
6. Penerimaan membuat data tenant dari pendaftaran dan mengubah role pengguna biasa menjadi tenant dalam satu transaksi. Tidak perlu mengulang penerimaan di Manajemen User.
7. Peserta yang diterima membuka dashboard tenant melalui login berikutnya atau tautan dashboard. Peserta mengelola profil usaha dan dokumennya.
8. Staf membuka program, tenant atau tahap untuk mengelola dan memvalidasi dokumen.

Akun admin, super admin, dan staf tidak otomatis diubah menjadi tenant. Satu akun dibatasi memiliki satu tenant dan satu program. Akun yang sudah terkait tenant tidak dipindahkan ke program lain melalui perubahan role. Keputusan yang sudah disimpan tidak dapat dikirim ulang untuk membentuk tenant ganda.

## Peran dan lokasi kerja

- **Admin / super admin:** keputusan pendaftaran di `/admin-dashboard`; akun di `/kelola-user`; program, tahap program, dan jadwal di `/kelola-program`.
- **Staf:** daftar program di `/staff-dashboard`; rincian program, tenant, dan tahap menggunakan alamat yang menyertakan ID program. Staf memperbaiki nama/kategori usaha pada rincian tenant serta memeriksa dokumen.
- **Tenant:** dokumen di `/tenant-dashboard`; kontak, deskripsi, media sosial, logo, dan foto produk di `/tenant-profile`.
- **Pengguna biasa:** informasi dan status pendaftaran pada `/`; formulir pendaftaran mengikuti ID jadwal.
- **Profil Akun:** `/profile`, untuk nama akun, email login, dan password. Ini berbeda dari Profil Usaha.

Sistem belum memiliki pembagian penugasan staf per program. Semua staf memiliki akses pengelolaan program sebagaimana struktur akses yang sudah ada. Tahap berada pada program dan berlaku untuk seluruh tenant pada program tersebut; tidak ada tahap independen per tenant atau kelulusan otomatis.

## Dokumen dan akses

Dokumen memakai tabel `inkubis_documents` dan relasi penerima `inkubis_document_accesses`. Berkas tersimpan di Google Drive. Aplikasi memeriksa akses sebelum membaca, menampilkan pratinjau, mengunduh, menghapus, atau memvalidasi.

Pilihan akses pengelola:

- **Tim pengelola:** hanya admin, super admin, dan staf.
- **Tenant terpilih:** pengelola, pengunggah tenant yang sah, dan tenant penerima dalam program yang sama.
- **Semua tenant program ini:** pengelola dan tenant program terkait. Nilai database `Public` tidak berarti tautan Drive dibuka untuk pengunjung anonim.

Unggahan tenant otomatis dibatasi ke programnya sendiri dan memakai akses tenant. Tenant tidak dapat membagikan dokumen ke program lain, memvalidasi dokumen, atau menghapus dokumen pengelola/peserta lain. Unggahan tenant sendiri dapat dihapus selama belum divalidasi. Validasi dilakukan staf melalui komponen dokumen yang sama di halaman program/detail.

Batas unggahan dokumen 10 MB. Format: PDF, Word, Excel, JPG, PNG, WebP. Pratinjau gambar tersedia langsung. Tampilan PDF bergantung dukungan browser; jika tidak tersedia, gunakan tombol unduh. Word dan Excel diunduh untuk dibuka dengan aplikasi yang sesuai.

Kegagalan unggahan tidak membuat catatan dokumen berhasil. Bila penyimpanan database gagal setelah unggahan, aplikasi mencoba membersihkan berkas baru. Penghapusan memakai pemeriksaan akses ulang dan mencoba memulihkan berkas bila penghapusan database gagal. Database dan Google Drive tidak memiliki transaksi atomik bersama; kegagalan pemulihan dicatat untuk diperiksa pengelola.

## Profil dan media usaha

Kontak, alamat, deskripsi, dan media sosial disimpan pada tenant yang sedang login. Nama usaha serta kategori diperbaiki pengelola melalui rincian tenant; program dan tahap dikelola pada program.

Logo dan foto disimpan pada disk `local` yang privat, bukan Google Drive. Pembacaan media melewati pemeriksaan akses aplikasi. Tenant lain tidak dapat membaca atau mengubah media usaha yang bukan miliknya.

Format gambar: JPG, PNG, WebP, maksimal 5 MB per berkas. Maksimal 10 foto per unggahan dan 20 foto per usaha. Foto memiliki deskripsi yang dapat diubah serta konfirmasi sebelum dihapus.

## Notifikasi dan tindakan

`NotificationHost.vue` menangani pesan sukses/gagal di seluruh aplikasi. Pesan sukses ditutup otomatis; kegagalan penyimpanan tetap terlihat sampai ditutup. Kesalahan isian tampil di dekat kolom. Tidak ada `alert()`, `confirm()`, atau `prompt()` browser pada alur aplikasi yang dikerjakan.

`ConfirmDialog.vue` dipakai untuk keputusan seleksi, penghapusan dokumen/foto, program, dan akun. Dialog memakai elemen native dialog untuk pengelolaan fokus, keyboard, serta pembatasan interaksi dengan halaman di belakangnya. Tombol tindakan dinonaktifkan selama permintaan berjalan. Modal yang sebelumnya terulang pada setiap baris tabel dipindahkan menjadi satu modal per halaman.

Penghapusan program yang memiliki tenant, pendaftaran, atau dokumen ditolak. Akun yang masih terkait data program dan akun admin yang sedang digunakan tidak dapat dihapus dari Manajemen User. Penghapusan akun pribadi juga menolak akun yang masih terkait data program.

## Materi pembelajaran

Materi pembelajaran bersifat global dan terpisah dari tahap operasional program. Strukturnya adalah tahap pembelajaran, klasikal, materi, submateri, lalu video. Struktur ini berlaku pada Pra Inkubasi, Inkubasi, dan Pasca Inkubasi. Admin dan super admin mengelola isi melalui **Kelola Materi** di `/kelola-materi`.

Klasikal, materi, submateri, dan video dapat ditambah, diubah, dihapus, serta diurutkan. Nomor seperti `2.3`, `2.3.1`, dan `2.3.1.1` dihitung dari `sort_order`, bukan disimpan sebagai bagian judul. Materi dan submateri baru disimpan sebagai draf. Submateri dapat memiliki satu atau lebih video. Submateri hanya dapat diterbitkan jika memiliki setidaknya satu video dengan judul dan link Google Drive yang valid. Materi hanya dapat diterbitkan setelah memiliki submateri terbit yang siap ditonton. Klasikal tanpa materi terbit yang siap ditonton tidak terlihat oleh pembaca.

Hak akses materi:

- **Admin / super admin:** mengelola isi dan melihat draf melalui pratinjau.
- **Staf:** membaca seluruh materi yang sudah terbit.
- **Tenant:** membaca materi terbit pada semua tahap.
- **Pengguna biasa:** membaca materi terbit pada semua tahap.
- **Pengunjung:** melihat tiga kartu tahap pada halaman depan dan diarahkan ke login ketika membukanya.

Link video harus berasal dari `drive.google.com`. Aplikasi menyimpan link dan memutarnya melalui pratinjau Drive di halaman materi; aplikasi tidak mengunggah video, memeriksa izin berbagi Google, menyimpan progres menonton, atau menyalin video ke server. Atur izin file Drive agar peserta yang dituju dapat membukanya.

Migrasi submateri tidak menghapus video lama. Video lama ditempatkan pada submateri `Pembahasan Utama`. Video lama pada materi Perizinan Industri ditempatkan pada `Materi lama — periksa kembali` karena pemetaan ke tujuh submateri baru tidak dapat dipastikan otomatis. Admin perlu memeriksa dan memindahkannya melalui pengelolaan materi.

Kurikulum awal dimasukkan tanpa menimpa perubahan admin dengan:

```powershell
php artisan db:seed --class=LearningContentSeeder
```

Seeder menggunakan nama tahap, klasikal, materi, dan video sebagai penanda sehingga pemanggilan ulang tidak membuat data yang sama dua kali. Materi awal tetap draf dan link videonya kosong.

## Data dan migrasi

Tabel utama: `users`, `inkubis_programs`, `inkubis_stages`, `jadwal_pendaftaran`, `form_pendaftarans`, `inkubis_tenants`, `inkubis_documents`, `inkubis_document_accesses`.

Migrasi tambahan Oktober 2026 menambahkan kontak pendaftaran; hubungan jadwal, status dan keputusan pendaftaran; profil/media tenant; serta metadata nama asli dan validasi dokumen. Semua data lama dipertahankan. Hubungan jadwal pada pendaftaran lama tetap kosong jika belum tercatat; sistem tidak menebak atau menghapus data lama untuk memasang batas unik.

Status pendaftaran: `pending`, `accepted`, `rejected`. Dokumen menggunakan `validated_at` dan `validated_by`. Tidak ada skor, daftar berkas wajib, atau persentase progres yang dikarang dari data contoh.

## Menjalankan dan konfigurasi

Jalankan `composer run dev`, lalu buka `http://127.0.0.1:8000`. Pada instalasi yang belum mendapat migrasi terbaru, jalankan `php artisan migrate`. Jangan memakai `migrate:fresh` pada database yang ingin dipertahankan.

Konfigurasi Google Drive dibaca dari:

- `GOOGLE_CLIENT_ID`
- `GOOGLE_CLIENT_SECRET`
- `GOOGLE_DRIVE_REFRESH_TOKEN`
- `GOOGLE_DRIVE_FOLDER`

Isi melalui `.env` lokal dengan kredensial dan izin folder yang benar. Jangan memasukkan nilainya ke dokumentasi, repositori, atau chat. Setelah mengubah konfigurasi, bersihkan cache konfigurasi jika pernah digunakan. Login Google memakai konfigurasi OAuth yang sama dan callback `/auth-google-callback`; tombolnya disembunyikan ketika konfigurasi dasarnya belum tersedia. Login email/password tetap dapat digunakan.

Bahasa pesan validasi lokal menggunakan `APP_LOCALE=id`. Waktu jadwal memakai `APP_TIMEZONE` dengan nilai bawaan `Asia/Jakarta`. Pastikan direktori `storage` dapat ditulis pada lingkungan tempat aplikasi dijalankan.

## Peta kode

- `routes/web.php`: alamat halaman, operasi, dan pembatasan role.
- `HomeController`: halaman depan, kartu materi, dan status pendaftaran pemilik akun.
- `FormPendaftaranController`: formulir, validasi jadwal, penyimpanan pendaftaran.
- `Admin/PendaftaranController`: keputusan dan unduhan berkas pendaftaran.
- `Admin/DashboardController`: daftar pendaftaran serta ringkasan sebenarnya.
- `Admin/ManajemenProgramController`: program, tahap, jadwal, dan folder Drive.
- `Admin/ManajemenUserController`: administrasi role dan akun.
- `TenantController`: profil usaha, media, dan dashboard tenant.
- `DocumentController` serta `InkubisDocumentPolicy`: satu proses penyimpanan dan aturan akses dokumen.
- `Staff/StaffProgramController`: rincian program/tahap/tenant berdasarkan data sebenarnya.
- `resources/js/Components/DocumentPanel.vue`: antarmuka dokumen bersama.
- `resources/js/Components/NotificationHost.vue` dan `ConfirmDialog.vue`: notifikasi dan konfirmasi bersama.
- `Admin/LearningContentController`: pengelolaan klasikal, materi, submateri, video, status, dan urutan.
- `LearningController`: pembacaan materi berdasarkan role dan tahap.
- `resources/js/Pages/Admin/KelolaMateri.vue`: antarmuka pengelolaan materi.
- `resources/js/Pages/Learning/Show.vue`: halaman pembelajaran untuk pengguna.
- `resources/js/Pages/Welcome.vue`: konten halaman publik dan pintu masuk tiga tahap materi.

## Bukti dan batas pengujian

Hasil terakhir: **77 pengujian otomatis lulus (523 pemeriksaan)** dan build Vite berhasil.

Pengujian otomatis mencakup autentikasi yang sudah ada, pendaftaran dan keputusan, pencegahan duplikasi, rollback penyimpanan, pembatasan akses antarakun/program, profil, foto, dokumen, dan validasi. Penyimpanan Google pada pengujian menggunakan fake/mock; pengujian rename folder memakai simulasi operasi adapter.

Pemeriksaan browser sebelumnya mencakup ukuran 390 × 844 piksel. Alur operasional yang dibuktikan: pendaftaran dan penerimaan admin, login tenant setelah diterima, penyimpanan profil/logo/foto setelah refresh, unggah dokumen, validasi staf, dan unduhan yang menghasilkan berkas. Pemeriksaan otomatis terbaru untuk modul materi mencakup CRUD submateri, satu atau beberapa video, validasi dan normalisasi link Drive, draf dan terbit, pengurutan, serta penomoran berdasarkan urutan tersimpan. Build frontend terbaru berhasil.

Konfigurasi Google Drive lokal belum tersedia saat pemeriksaan. Koneksi, unggah, rename folder, dan unduh pada Google Drive asli belum terverifikasi. Link video kurikulum masih kosong sehingga izin berbagi dan pemutaran file Drive asli juga belum dapat dibuktikan. Konfigurasi layanan dan pemeriksaan nyata tetap diperlukan sebelum aplikasi dinyatakan siap operasional penuh. Pengiriman email pemulihan password dan login Google juga perlu diverifikasi dengan layanan nyata jika akan digunakan.
