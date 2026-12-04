# PROJECT PROGRESS — UndangKu

## Status Proyek Terkini

- **Tahap Terakhir yang Berhasil**: Tahap 2 — Database dan Backend (`Selesai`)
- **Tanggal Pembaruan**: 2026-12-04
- **Lingkungan Terverifikasi**: Windows, XAMPP (PHP 8.2.12, Apache 2.4, MariaDB/MySQL 10.4.32), Git 2.49.0

---

## Fitur yang Sudah Selesai

### Tahap 1 — Analisis dan Persiapan Proyek (`Selesai`)
- Struktur folder modular PHP Native, konfigurasi `.env` / `.env.example`, proteksi `.htaccess` direktori internal & `uploads/`, `Core\Env`, `Core\App`, `Core\Database`, `Core\Router`, `Core\View`, `Core\Logger`, `Core\ErrorHandler`, `Core\Translator`, homepage sementara bilingual (`ID`/`EN`), halaman error `404`/`500`, `README.md`, dan checkpoint Git `b3147f9`.

### Tahap 2 — Database dan Backend (`Selesai`)
1. **Rancangan ERD & Dokumentasi Relasi**
   - Membuat [`docs/ERD_AND_RELATIONS.md`](docs/ERD_AND_RELATIONS.md) berisi diagram ERD Mermaid dan dokumentasi lengkap 35 tabel beserta primary key, foreign key (`46` relasi), unique constraint, index, kebijakan snapshot pesanan, dan soft delete.
2. **Skema SQL & Migrasi Modular (`database/`)**
   - Membuat [`database/schema.sql`](database/schema.sql) untuk impor langsung via phpMyAdmin (35 tabel `InnoDB`, `utf8mb4_unicode_ci`, 46 foreign key).
   - Membuat 5 file migrasi modular:
     - `001_create_auth_and_users.sql` (`schema_migrations`, `users`, `admins`, `user_verifications`, `otp_tokens`)
     - `002_create_catalog_and_packages.sql` (`template_categories`, `templates`, `template_tags`, `template_tag_map`, `packages`, `package_features`, `music_catalog`, `vouchers`)
     - `003_create_orders_and_payments.sql` (`orders`, `order_items`, `payment_transactions`, `payment_proofs`)
     - `004_create_invitations_and_guests.sql` (`invitations`, `invitation_events`, `invitation_photos`, `rsvps`, `guestbook_entries`, `digital_envelopes`, `reviews`, `favorites`)
     - `005_create_content_support_and_audit.sql` (`notifications`, `website_contents`, `blog_categories`, `blog_articles`, `contact_information`, `live_chat_conversations`, `live_chat_messages`, `customer_service_schedules`, `holidays`, `audit_logs`)
   - Membuat CLI migration runner [`database/migrate.php`](database/migrate.php) dengan tracking idempoten di `schema_migrations`.
   - Tidak mengasumsikan harga, durasi paket, rekening bank, maupun domain produksi.
3. **Database Seeder Data Dummy**
   - Membuat [`database/seeders/DummyDataSeeder.php`](database/seeders/DummyDataSeeder.php) dan CLI runner [`database/seed.php`](database/seed.php) untuk mengisi data dummy pengujian secara idempoten tanpa duplikasi.
4. **Fondasi Backend & 33 Model PHP (`core/`, `models/`)**
   - Memperluas [`Core\Database`](core/Database.php) dengan helper transaksi (`beginTransaction`, `commit`, `rollBack`, `lastInsertId`).
   - Membuat [`Core\BaseModel`](core/BaseModel.php) berbasis PDO prepared statements dengan validasi identifier SQL, whitelist `$fillable`, dan dukungan `softDelete`.
   - Membuat 33 model PHP di folder `models/` untuk seluruh entitas bisnis dan operasional.
   - Menambahkan proteksi `.htaccess` pada folder `docs/` dan memblokir akses `docs/` di `.htaccess` root.

---

## Fitur yang Belum Selesai (Tahap Berikutnya)

- Modul autentikasi pengguna & admin (register, login, verifikasi email, OTP, Google Sign-In OAuth 2.0, CSRF, Google reCAPTCHA).
- Katalog tema undangan & paket di sisi frontend/backend controller.
- Alur pemesanan, penerapan voucher, dan unggah bukti pembayaran (adapter Google Cloud Storage).
- Layanan email Gmail SMTP & adapter Google Cloud Translation API.
- Builder undangan digital, halaman undangan publik (`/{slug}`), RSVP, buku tamu, dan amplop digital.
- Panel admin (verifikasi pembayaran, manajemen konten/blog, live chat, jadwal CS, audit log).

---

## Error dan Solusi Selama Pengembangan

1. **Parser migrasi melewati statement SQL pertama pada `002_create_catalog_and_packages.sql`**
   - *Masalah*: Statement pertama file migrasi diawali komentar `-- Migration 002...`, sehingga pengecekan `str_starts_with($trimmed, '--')` di `database/migrate.php` melewatkan `CREATE TABLE template_categories` dan menyebabkan error FK `errno: 150` pada `templates`.
   - *Solusi*: Mengubah `database/migrate.php` agar menyaring baris komentar `--` terlebih dahulu sebelum mengecek kekosongan statement.
2. **Output CLI menampilkan HTML error 500 saat exception terjadi di skrip terminal**
   - *Masalah*: `Core\ErrorHandler::handleException()` sebelumnya merender view HTML meski dijalankan dari CLI (`migrate.php`/`seed.php`).
   - *Solusi*: Menambahkan cabang `PHP_SAPI === 'cli'` di `core/ErrorHandler.php` agar mencetak pesan ringkas ke `STDERR` dan keluar dengan status `1` sambil tetap mencatat detail ke `logs/app.log`.

---

## Langkah Berikutnya

- Menunggu instruksi untuk **Tahap 3** (umumnya: sistem autentikasi pengguna, verifikasi email/OTP, Google Sign-In, proteksi CSRF, dan reCAPTCHA).
