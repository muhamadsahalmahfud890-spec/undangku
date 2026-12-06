# UndangKu — Platform Pemesanan Undangan Pernikahan Digital

Platform website pemesanan undangan pernikahan digital yang dibangun secara bertahap menggunakan **PHP Native (8.2+)**, **MySQL (PDO)**, **HTML5**, **CSS3**, dan **JavaScript** untuk lingkungan **XAMPP** dan **Shared Hosting**.

---

## Struktur Direktori

```text
undangku/
├── assets/          # CSS, JavaScript (termasuk editor & live chat SSE), dan gambar publik
├── config/          # Konfigurasi aplikasi, database, layanan eksternal, dan bahasa (ID/EN)
├── controllers/     # Controller HTTP (Publik, Auth, Dashboard, Editor, Checkout, CMS, Admin, Support)
├── core/            # Fondasi inti (App, Env, Database, Router, View, Csrf, Logger, ErrorHandler, Translator)
├── database/        # schema.sql, migrasi 001–012, migrate.php, create_admin.php, send_reminders.php
├── docs/            # Dokumentasi Deployment, Live Chat & Integrasi, Panduan Admin & Pelanggan
├── logs/            # Log aplikasi & simulasi email (dilindungi .htaccess)
├── middleware/      # Auth, Guest, AdminAuth, AuthorizeCustomer, AuthorizeAdmin, CsrfMiddleware
├── models/          # 35+ Model PDO berbasis Core\BaseModel
├── public/          # Front controller (index.php) dan .htaccess
├── routes/          # Definisi route web
├── services/        # Layanan bisnis (Checkout, PaymentVerification, Rsvp, LiveChat, Mail, Notification, dll)
├── storage/         # Cache, sesi, dan bukti bayar privat dev (dilindungi .htaccess)
├── uploads/         # Unggahan gambar pengguna (eksekusi PHP diblokir)
├── views/           # Template HTML/PHP modular (publik, dashboard, editor, undangan publik, admin)
├── .env.example             # Template konfigurasi development
├── .env.production.example  # Template konfigurasi production
├── .htaccess                # Proteksi folder internal, header keamanan, dan rewrite ke public/
└── PROJECT_PROGRESS.md      # Catatan checkpoint seluruh tahap pengembangan
```

---

## Prasyarat

- **PHP 8.2+** dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `json`, `gd`.
- **MySQL 8.0+ / MariaDB 10.4+** (`utf8mb4` dan `InnoDB`).
- **Apache 2.4** dengan `mod_rewrite` dan `mod_headers` aktif (`AllowOverride All`).

---

## Instalasi Development (XAMPP)

1. Letakkan proyek di `d:\xampp\htdocs\undangku`.
2. Salin `.env.example` menjadi `.env` dan sesuaikan `DB_HOST`, `DB_NAME=undangku_db`, `DB_USER=root`, `DB_PASS`.
3. Jalankan Apache (`80`) dan MySQL (`3306`) dari XAMPP Control Panel.
4. Impor `database/schema.sql` ke MySQL (`undangku_db`), lalu jalankan:
   ```powershell
   php database/migrate.php
   ```
5. Akses aplikasi:
   - Homepage: `http://localhost/undangku/`
   - Health check JSON: `http://localhost/undangku/health`
   - Login Admin: `http://localhost/undangku/admin/login`

---

## Dokumentasi Lengkap

- **Deployment, Domain/SSL, Backup & Restore, dan Kredensial Production**: [docs/DEPLOYMENT_GUIDE.md](docs/DEPLOYMENT_GUIDE.md)
- **Live Chat Real-Time (SSE & Pusher), Gmail SMTP & Cron**: [docs/LIVE_CHAT_INTEGRATION.md](docs/LIVE_CHAT_INTEGRATION.md)
- **Panduan Penggunaan Admin**: [docs/ADMIN_GUIDE.md](docs/ADMIN_GUIDE.md)
- **Panduan Penggunaan Pelanggan**: [docs/CUSTOMER_GUIDE.md](docs/CUSTOMER_GUIDE.md)

---

## Keamanan

- Jangan pernah mengunggah `.env`, kunci JSON Google Cloud, atau file backup `.sql` ke Git.
- Semua input dilindungi **CSRF Token**, prepared statement **PDO**, sanitasi output (`e()`), progressive rate limiting (`auth_rate_limits`), validasi file upload (MIME/ekstensi/ukuran/`getimagesize`), serta aturan `.htaccess` yang memblokir akses langsung ke `.env`, `core/`, `config/`, `logs/`, `storage/`, dan `database/`.
