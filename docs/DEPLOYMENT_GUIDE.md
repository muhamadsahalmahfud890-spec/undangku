# Panduan Deployment & Konfigurasi Production — UndangKu

Panduan ini menjelaskan langkah-langkah memindahkan aplikasi **UndangKu** (PHP Native 8.2+, MySQL/MariaDB, Apache/Shared Hosting) ke lingkungan production secara aman.

---

## 1. Persyaratan Server & Shared Hosting

- **PHP**: `8.2+` dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `json`, `gd`.
- **Database**: MySQL `8.0+` atau MariaDB `10.4+` (dukungan `utf8mb4` dan `InnoDB`).
- **Web Server**: Apache 2.4 dengan `mod_rewrite` dan `mod_headers` aktif (`AllowOverride All`).
- **SSL/HTTPS**: Sertifikat SSL aktif (Let's Encrypt / AutoSSL cPanel).

---

## 2. Instalasi File & Konfigurasi `.env` Production

1. Unggah seluruh kode proyek ke direktori root hosting (misal `public_html/` atau subdomain root).
   - Pastikan file `.htaccess` di root dan `public/.htaccess` ikut terunggah.
   - Pastikan direktori `logs/`, `storage/`, dan `uploads/` memiliki izin tulis PHP (`0755`).
2. Salin `.env.production.example` menjadi `.env`:
   ```bash
   cp .env.production.example .env
   chmod 600 .env
   ```
3. Sesuaikan nilai dasar di `.env`:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://domainanda.com`
   - `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` sesuai database cPanel/hosting.

> **Penting:** Jangan pernah mengunggah `.env` atau file kunci JSON ke Git.

---

## 3. Inisialisasi SQL Database Production

1. Buat database dan user MySQL di cPanel / panel hosting, lalu beri hak penuh (`ALL PRIVILEGES`).
2. Impor struktur lengkap database dari `database/schema.sql`:
   ```bash
   mysql -u DB_USER -p DB_NAME < database/schema.sql
   ```
   (Atau impor melalui **phpMyAdmin**).
3. Jalankan script migrasi untuk memastikan tabel `migrations` tercatat bersih:
   ```bash
   php database/migrate.php
   ```

---

## 4. Panduan Pembuatan Admin Pertama

Sesuai arsitektur UndangKu (semua admin memiliki hak akses setara, tanpa role super-admin):
1. Jalankan script CLI pembuatan admin pertama di server:
   ```bash
   php database/create_admin.php "Nama Admin" "admin@domainanda.com" "PasswordKuat#123"
   ```
2. Login melalui `https://domainanda.com/admin/login`, lalu verifikasi OTP 2FA yang dikirim ke email admin.
3. Admin berikutnya dapat ditambahkan langsung melalui dashboard admin (`/admin/admins`).

---

## 5. Konfigurasi Layanan Eksternal

### A. Gmail SMTP
1. Aktifkan **2-Step Verification** pada akun Google pengirim.
2. Buat **App Password** (16 digit) pada Google Account Security.
3. Isi `.env`:
   ```env
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_USERNAME=emailanda@gmail.com
   MAIL_PASSWORD=app-password-16-digit
   MAIL_ENCRYPTION=tls
   MAIL_FROM_ADDRESS=emailanda@gmail.com
   MAIL_FROM_NAME="UndangKu"
   ```
4. Pada `APP_ENV=production`, Mode Simulasi dinonaktifkan untuk layanan keamanan dan pengiriman email nyata menggunakan Gmail SMTP; seluruh status pengiriman dan kegagalan dicatat di `email_logs`.

### B. Google OAuth (Google Sign-In)
1. Buka Google Cloud Console → **APIs & Services → Credentials**.
2. Buat **OAuth 2.0 Client ID** (Web application).
3. Tambahkan Authorized Redirect URI:
   `https://domainanda.com/auth/google/callback`
4. Isi `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, dan `GOOGLE_REDIRECT_URI` di `.env`.

### C. Google Cloud Translation API
1. Aktifkan **Cloud Translation API** pada Google Cloud Console.
2. Buat API Key (batasi hanya untuk Cloud Translation API).
3. Isi `GOOGLE_TRANSLATE_API_KEY` dan `GOOGLE_CLOUD_PROJECT_ID` di `.env`.

### D. Google Cloud Storage (Bukti Pembayaran Privat)
1. Buat bucket privat di Google Cloud Storage (tanpa public access).
2. Buat Service Account dengan peran **Storage Object Admin** pada bucket tersebut, lalu unduh file JSON key.
3. Simpan file JSON key **di luar web root** (misal `/home/user/secrets/gcs-key.json`, izin `600`).
4. Isi `GCS_BUCKET` dan `GCS_KEY_FILE_PATH` di `.env`.

### E. Google reCAPTCHA
1. Daftarkan domain pada **Google reCAPTCHA Admin** (v2 Checkbox).
2. Isi `RECAPTCHA_SITE_KEY` dan `RECAPTCHA_SECRET_KEY` di `.env`.
   *(Catatan: Pada `APP_ENV=production`, verifikasi reCAPTCHA wajib valid dan mode simulasi otomatis ditolak).*

### F. Live Chat Real-Time (SSE & Pusher Opsional)
- Transport bawaan menggunakan **Server-Sent Events (SSE)** (`/chat/stream` dan `/admin/chat/stream`).
- Jika Shared Hosting membatasi koneksi PHP jangka panjang, isi `PUSHER_APP_ID`, `PUSHER_KEY`, `PUSHER_SECRET`, dan `PUSHER_CLUSTER` di `.env` (lihat `docs/LIVE_CHAT_INTEGRATION.md`).

---

## 6. Konfigurasi Domain, SSL, dan Cron Job

1. Arahkan DNS A/CNAME domain ke IP server hosting dan aktifkan SSL (HTTPS).
2. Pada `.htaccess` root, Anda dapat menambahkan redirect HTTPS paksa saat production:
   ```apache
   RewriteCond %{HTTPS} !=on
   RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
   ```
3. Tambahkan **Cron Job** setiap 1 jam untuk pengingat masa aktif undangan H-7 dan H-3:
   ```bash
   0 * * * * php /home/user/public_html/database/send_reminders.php >/dev/null 2>&1
   ```

---

## 7. Dokumentasi Backup & Restore

### Backup Database & File Penting
Jalankan backup terjadwal (harian/mingguan) dan simpan di luar folder publik:
```bash
mysqldump -u DB_USER -p --single-transaction --routines --triggers DB_NAME > /home/user/backups/undangku_$(date +%F).sql
tar -czf /home/user/backups/undangku_files_$(date +%F).tar.gz uploads/ storage/private_proofs/ .env
```

### Restore Database & File
1. Restore database:
   ```bash
   mysql -u DB_USER -p DB_NAME < /home/user/backups/undangku_YYYY-MM-DD.sql
   ```
2. Restore file unggahan & konfigurasi:
   ```bash
   tar -xzf /home/user/backups/undangku_files_YYYY-MM-DD.tar.gz -C /home/user/public_html/
   ```
3. Verifikasi tabel & kesehatan aplikasi dengan mengakses `https://domainanda.com/health`.
