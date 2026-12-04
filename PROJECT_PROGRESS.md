# PROJECT PROGRESS — UndangKu

## Status Proyek Terkini

- **Tahap Terakhir yang Berhasil**: Tahap 3 — Autentikasi dan Dashboard (`Selesai`)
- **Tanggal Pembaruan**: 2026-12-04
- **Lingkungan Terverifikasi**: Windows, XAMPP (PHP 8.2.12, Apache 2.4, MariaDB/MySQL 10.4.32), Git 2.49.0

---

## Fitur yang Sudah Selesai

### Tahap 1 — Analisis dan Persiapan Proyek (`Selesai`)
- Struktur folder modular PHP Native, `.env`/`.env.example`, proteksi `.htaccess`, `Core\App`, `Core\Database`, `Core\Router`, `Core\View`, `Core\Logger`, `Core\ErrorHandler`, `Core\Translator`, homepage sementara bilingual, error 404/500, `README.md` (commit `b3147f9`).

### Tahap 2 — Database dan Backend (`Selesai`)
- ERD & dokumentasi 35 tabel / 46 FK ([`docs/ERD_AND_RELATIONS.md`](docs/ERD_AND_RELATIONS.md)), skema gabungan [`database/schema.sql`](database/schema.sql), 5 migrasi awal, CLI runner [`database/migrate.php`](database/migrate.php), seeder [`database/seeders/DummyDataSeeder.php`](database/seeders/DummyDataSeeder.php), [`Core\BaseModel`](core/BaseModel.php), serta 33 model PHP di `models/` (commit `90b39f7`).

### Tahap 3 — Autentikasi dan Dashboard (`Selesai`)
1. **Penyelarasan Skema & Keamanan Sesi/Request**
   - Migrasi [`006_align_admin_roles_and_auth.sql`](database/migrations/006_align_admin_roles_and_auth.sql): menghapus role `super_admin` dan menyamakan seluruh admin pada `role = 'admin'`, menambah `users.two_factor_enabled`, dukungan OTP admin + cooldown pengiriman ulang pada `otp_tokens`, serta tabel `auth_rate_limits` untuk progressive rate limiting.
   - [`Core\Csrf`](core/Csrf.php), [`Core\Flash`](core/Flash.php), [`Middleware\CsrfMiddleware`](middleware/CsrfMiddleware.php), dan halaman error `403` ([`views/errors/403.php`](views/errors/403.php)).
2. **Middleware Autentikasi & Otorisasi**
   - Pemisahan sesi pelanggan dan admin secara ketat: [`AuthMiddleware`](middleware/AuthMiddleware.php), [`GuestMiddleware`](middleware/GuestMiddleware.php), [`AuthorizeCustomerMiddleware`](middleware/AuthorizeCustomerMiddleware.php), [`AdminAuthMiddleware`](middleware/AdminAuthMiddleware.php), [`AdminGuestMiddleware`](middleware/AdminGuestMiddleware.php), [`AuthorizeAdminMiddleware`](middleware/AuthorizeAdminMiddleware.php).
3. **Layanan Keamanan & Integrasi**
   - [`Services\RateLimiter`](services/RateLimiter.php): progressive rate limiting (30s, 60s, 300s, 900s).
   - [`Services\MailService`](services/MailService.php): pengirim email Gmail SMTP (`stream_socket_client` TLS/SSL) dengan Mode Simulasi jelas ke `logs/mail_simulation.log` jika kredensial `.env` kosong.
   - [`Services\OtpService`](services/OtpService.php): OTP 6 digit masa berlaku 5 menit, maksimal 5 percobaan verifikasi, jeda kirim ulang 60 detik, dan batas pengiriman per jam.
   - [`Services\GoogleOAuthService`](services/GoogleOAuthService.php): OAuth 2.0 server-side + Mode Simulasi eksplisit (`/auth/google/simulate`, nonaktif di produksi) jika kredensial Google belum tersedia.
   - [`Services\AuditService`](services/AuditService.php): pencatat aktivitas ke tabel `audit_logs`.
4. **Fitur Pelanggan (`AuthController`, `GoogleAuthController`, `CustomerDashboardController`)**
   - Registrasi email & password, verifikasi email token, kirim ulang verifikasi, login + OTP dua faktor, Google Sign-In, lupa password & reset password dengan token aman, logout, dashboard ringkasan (`/dashboard`), riwayat pesanan (`/dashboard/orders`), daftar undangan (`/dashboard/invitations`), daftar template favorit (`/dashboard/favorites`), serta pengaturan profil & ubah password (`/dashboard/profile`).
5. **Fitur Admin (`AdminAuthController`, `AdminDashboardController`)**
   - Admin pertama disiapkan di database; login admin + OTP dua faktor wajib, dashboard admin (`/admin/dashboard`), pengelolaan & penambahan akun admin setara (`/admin/admins`), pengelolaan pelanggan (`/admin/customers`), aktivasi/deaktivasi akun admin & pelanggan, serta audit log aktivitas (`/admin/audit-logs`).
6. **Dokumentasi Konfigurasi**
   - Membuat [`docs/GMAIL_SMTP_AND_GOOGLE_OAUTH.md`](docs/GMAIL_SMTP_AND_GOOGLE_OAUTH.md).

---

## Fitur yang Belum Selesai (Tahap Berikutnya)

- Katalog publik tema undangan & paket + halaman detail + Google reCAPTCHA pada form publik.
- Alur pemesanan (checkout), penerapan voucher, dan unggah bukti pembayaran (adapter Google Cloud Storage).
- Verifikasi pembayaran oleh admin & aktivasi undangan otomatis.
- Builder undangan digital, halaman undangan publik (`/{slug}`), RSVP, buku tamu, dan amplop digital.
- Adapter Google Cloud Translation API, blog publik, manajemen konten website, dan live chat CS.

---

## Error dan Solusi Selama Pengembangan

1. **`CsrfMiddleware` menimpa status HTTP `403` menjadi `302` saat memanggil `redirect()`**
   - *Masalah*: Pemanggilan `header('Location: ...')` setelah `http_response_code(403)` menyebabkan PHP mengembalikan kode status `302` alih-alih `403`.
   - *Solusi*: Mengubah `CsrfMiddleware` agar merender view [`views/errors/403.php`](views/errors/403.php) secara langsung dengan `http_response_code(403)` dan menghentikan eksekusi route.

---

## Langkah Berikutnya

- Menunggu instruksi untuk **Tahap 4** (katalog tema & paket, sistem pemesanan, voucher, unggah bukti pembayaran GCS, atau fitur PRD berikutnya sesuai prioritas Anda).
