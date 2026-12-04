# UndangKu — Platform Pemesanan Undangan Pernikahan Digital

Platform website pemesanan undangan pernikahan digital yang dibangun secara bertahap menggunakan **PHP Native**, **MySQL (PDO)**, **HTML5**, **CSS3**, dan **JavaScript** untuk lingkungan **XAMPP** dan **Shared Hosting**.

---

## Struktur Direktori

```text
undangku/
├── assets/          # CSS, JavaScript, dan gambar publik
├── config/          # Konfigurasi aplikasi, database, layanan eksternal, dan bahasa
├── controllers/     # Controller HTTP
├── core/            # Fondasi inti (App, Env, Database, Router, View, Logger, ErrorHandler, Translator)
├── database/        # Skrip inisialisasi dan migrasi database
├── logs/            # Log aplikasi (dilindungi .htaccess)
├── models/          # Model data (disiapkan untuk tahap fitur bisnis)
├── public/          # Front controller (index.php) dan .htaccess
├── routes/          # Definisi route web
├── storage/         # Cache dan file sesi (dilindungi .htaccess)
├── uploads/         # Direktori unggahan pengguna (eksekusi PHP diblokir)
├── views/           # Template tampilan HTML/PHP (layouts, home, errors)
├── .env.example     # Template konfigurasi environment
├── .htaccess        # Aturan Apache root dan proteksi folder internal
└── PROJECT_PROGRESS.md
```

---

## Prasyarat

- **XAMPP** (Apache 2.4 + PHP 8.2+ dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `json`).
- **MySQL / MariaDB** dan **phpMyAdmin**.
- Modul Apache `mod_rewrite` aktif dan `AllowOverride All` pada direktori `htdocs`.

---

## Panduan Instalasi Awal (XAMPP)

1. **Letakkan proyek di direktori XAMPP**
   Pastikan folder proyek berada di:
   `d:\xampp\htdocs\undangku`

2. **Siapkan file environment**
   Salin `.env.example` menjadi `.env`:
   ```powershell
   Copy-Item .env.example .env
   ```
   Sesuaikan konfigurasi lokal di `.env`:
   - `APP_URL=http://localhost/undangku`
   - `DB_HOST=127.0.0.1`
   - `DB_PORT=3306`
   - `DB_NAME=undangku_db`
   - `DB_USER=root`
   - `DB_PASS=` (sesuai password MySQL lokal Anda)

   > **Catatan Keamanan:** Jangan pernah mengunggah `.env` ke repositori Git atau menaruh kredensial layanan eksternal langsung di dalam kode sumber.

3. **Jalankan Apache dan MySQL melalui XAMPP Control Panel**
   Pastikan layanan **Apache** (port `80`) dan **MySQL** (port `3306`) dalam status aktif.

4. **Buat database di MySQL / phpMyAdmin**
   Buka `http://localhost/phpmyadmin` lalu impor file `database/init.sql`, atau jalankan lewat CLI MySQL:
   ```powershell
   d:\xampp\mysql\bin\mysql.exe -u root < database\init.sql
   ```

5. **Akses aplikasi melalui browser**
   - Homepage: `http://localhost/undangku/`
   - Endpoint cek kesehatan JSON: `http://localhost/undangku/health`
   - Uji halaman 404: `http://localhost/undangku/halaman-tidak-ditemukan`
   - Ganti bahasa: `http://localhost/undangku/lang/id` atau `http://localhost/undangku/lang/en`

---

## Konfigurasi Layanan Eksternal (Untuk Tahap Berikutnya)

Variabel berikut disiapkan di `.env.example` dan `config/services.php` (dibiarkan kosong pada Tahap 1):
- **Gmail SMTP**: `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`
- **Google Sign-In**: `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`
- **Google Cloud Translation API**: `GOOGLE_TRANSLATE_API_KEY`, `GOOGLE_CLOUD_PROJECT_ID`
- **Google Cloud Storage**: `GCS_BUCKET`, `GCS_KEY_FILE_PATH`
- **Google reCAPTCHA**: `RECAPTCHA_SITE_KEY`, `RECAPTCHA_SECRET_KEY`
