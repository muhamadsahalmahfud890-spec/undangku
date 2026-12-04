# PROJECT PROGRESS — UndangKu

## Status Proyek Terkini

- **Tahap Terakhir yang Berhasil**: Tahap 1 — Analisis dan Persiapan Proyek (`Selesai`)
- **Tanggal Pembaruan**: 2026-12-04
- **Lingkungan Terverifikasi**: Windows, XAMPP (PHP 8.2.12, Apache 2.4, MariaDB/MySQL 10.4.32), Git 2.49.0

---

## Fitur yang Sudah Selesai

### Tahap 1 — Analisis dan Persiapan Proyek
1. **Pemeriksaan Lingkungan & Direktori**
   - Memastikan direktori `d:\xampp\htdocs\undangku` bersih sebelum inisialisasi.
   - Memverifikasi ekstensi PHP (`PDO`, `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `json`) dan konfigurasi Apache (`mod_rewrite`, `AllowOverride All`).
2. **Struktur Direktori Modular PHP Native**
   - Memisahkan direktori: `config/`, `core/`, `controllers/`, `models/`, `views/`, `public/`, `assets/`, `uploads/`, `routes/`, `database/`, `storage/`, `logs/`.
3. **Konfigurasi Environment & Keamanan Dasar**
   - Membuat `.env.example`, `.env` (lokal), dan `.gitignore` agar rahasia tidak masuk kode maupun Git.
   - Memasang `.htaccess` di root proyek dan di folder internal (`config`, `core`, `controllers`, `models`, `views`, `routes`, `database`, `storage`, `logs`) dengan `Require all denied`.
   - Memblokir eksekusi skrip PHP/CGI di direktori `uploads/`.
   - Menambahkan header keamanan dasar (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`).
4. **Fondasi Inti (`core/`) & Routing**
   - `Core\Env`: pemuat variabel `.env` tanpa library eksternal.
   - `Core\App`: bootstrap aplikasi, PSR-4-like autoloader, timezone, dan sesi HTTP-only / SameSite Lax.
   - `Core\Database`: koneksi PDO MySQL dengan prepared statements dan `checkConnection()`.
   - `Core\Router`: router HTTP Native (`GET`, `POST`, parameter `{param}`, fallback 404).
   - `Core\View`: renderer layout + view dengan helper `e()` untuk mitigasi XSS.
   - `Core\Logger` & `Core\ErrorHandler`: pencatatan log ke `logs/app.log` dan penanganan error 500 yang aman.
   - `Core\Translator`: dukungan bilingual Bahasa Indonesia (default) dan Bahasa Inggris (`config/lang/id.php`, `config/lang/en.php`).
5. **Database Awal**
   - Membuat `database/init.sql` untuk inisialisasi skema `undangku_db` (`utf8mb4_unicode_ci`).
6. **Tampilan Sementara & Halaman Error**
   - Homepage sementara (`views/home/index.php`) dengan desain modern minimalis responsif, status infrastruktur lokal, tombol cek kesehatan (`/health`), dan pengalih bahasa `ID | EN`.
   - Halaman error `404` (`views/errors/404.php`) dan `500` (`views/errors/500.php`).
7. **Dokumentasi Awal**
   - Membuat `README.md` berisi struktur folder dan panduan instalasi XAMPP.

---

## Fitur yang Belum Selesai (Tahap Berikutnya)

- Skema tabel bisnis database (pengguna, paket, tema undangan, pesanan, undangan, tamu/RSVP, ucapan, pembayaran).
- Sistem autentikasi pengguna & Google Sign-In OAuth 2.0.
- Proteksi CSRF dan Google reCAPTCHA pada form publik/autentikasi.
- Katalog tema undangan, sistem pemesanan, dan unggah bukti pembayaran (adapter Google Cloud Storage).
- Notifikasi email Gmail SMTP.
- Integrasi Google Cloud Translation API untuk terjemahan konten dinamis undangan.
- Panel admin untuk verifikasi pembayaran dan pengelolaan pesanan.

---

## Error dan Solusi Selama Pengembangan

1. **PowerShell `Test-NetConnection` gagal pada konsol non-interaktif**
   - *Masalah*: `Write-Progress` pada `Test-NetConnection` memunculkan `HostException (Access is denied 0x5)`.
   - *Solusi*: Mengganti pengecekan port TCP dalam skrip pengujian dengan `System.Net.Sockets.TcpClient`.
2. **Akses direktori XAMPP (`mysql/data`, `apache/logs`) & pembacaan `.env` di dalam terminal sandbox**
   - *Masalah*: Proses `mysqld.exe`, `httpd.exe`, dan pembacaan `.env` ditolak saat berjalan di mode sandbox terisolasi.
   - *Solusi*: Menjalankan verifikasi runtime Apache/MySQL dan PHP CLI di luar sandbox (`BypassSandbox`) untuk memverifikasi perilaku aktual XAMPP.
3. **Buffer output `ob_start()` pada pengujian `ErrorHandler::handleException()`**
   - *Masalah*: `ErrorHandler::handleException()` memanggil `ob_end_clean()` untuk membersihkan output parsial sebelum merender halaman 500, sehingga `ob_start()` di skrip uji ikut terhapus.
   - *Solusi*: Menguji `ErrorController::serverError()` dengan `ob_start()` dan menguji `ErrorHandler::handleException()` melalui proses CLI terisolasi agar output HTML 500 dan penulisan `logs/app.log` terverifikasi akurat.

---

## Langkah Berikutnya

- Menunggu persetujuan dan PRD/spesifikasi untuk **Tahap 2** (perancangan skema database inti & autentikasi pengguna / admin).
