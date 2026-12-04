# Dokumentasi Konfigurasi Gmail SMTP, Google Sign-In OAuth 2.0, & Admin Awal

Dokumen ini menjelaskan konfigurasi integrasi eksternal pada **Tahap 3** tanpa menaruh kredensial sensitif di dalam kode sumber. Seluruh kredensial wajib ditempatkan pada file `.env`.

---

## 1. Konfigurasi Gmail SMTP

Digunakan oleh [`Services\MailService`](../services/MailService.php) untuk mengirim:
- Tautan verifikasi email pendaftaran.
- Kode OTP dua faktor (pelanggan & admin).
- Tautan reset password.

### Variabel `.env`
```ini
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=alamat_gmail_anda@gmail.com
MAIL_PASSWORD=app_password_16_karakter
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=alamat_gmail_anda@gmail.com
MAIL_FROM_NAME="UndangKu"
```

### Langkah Pengaktifan di Akun Google
1. Aktifkan **2-Step Verification** pada akun Google pengirim.
2. Buat **App Password** khusus untuk aplikasi web (16 karakter tanpa spasi).
3. Isi `MAIL_USERNAME`, `MAIL_PASSWORD`, dan `MAIL_FROM_ADDRESS` di `.env`.
4. Untuk port `587`, gunakan `MAIL_ENCRYPTION=tls` (STARTTLS). Untuk port `465`, gunakan `MAIL_ENCRYPTION=ssl`.

### Mode Simulasi Email (Tanpa Kredensial)
Jika `MAIL_USERNAME`, `MAIL_PASSWORD`, atau `MAIL_FROM_ADDRESS` kosong di `.env`:
- `MailService` otomatis berjalan dalam **Mode Simulasi**.
- Isi email (tautan verifikasi, tautan reset password, dan kode OTP) dicatat ke `logs/mail_simulation.log` serta ditampilkan pada banner debug lokal saat `APP_DEBUG=true` dan `APP_ENV=local`.

---

## 2. Konfigurasi Google Sign-In (OAuth 2.0)

Digunakan oleh [`Services\GoogleOAuthService`](../services/GoogleOAuthService.php) dan [`Controllers\GoogleAuthController`](../controllers/GoogleAuthController.php) dengan validasi `state` CSRF dan pertukaran token server-side melalui cURL.

### Variabel `.env`
```ini
GOOGLE_CLIENT_ID=your_google_oauth_client_id
GOOGLE_CLIENT_SECRET=your_google_oauth_client_secret
GOOGLE_REDIRECT_URI=http://localhost/undangku/auth/google/callback
```

### Langkah Pengaktifan di Google Cloud Console
1. Buka Google Cloud Console → **APIs & Services** → **Credentials**.
2. Konfigurasikan **OAuth consent screen** (External/Internal) dengan scope `openid`, `email`, dan `profile`.
3. Buat **OAuth client ID** bertipe **Web application**.
4. Tambahkan **Authorized redirect URIs** sesuai environment Anda:
   - Lokal XAMPP: `http://localhost/undangku/auth/google/callback`
   - Produksi: `https://<domain-anda>/auth/google/callback`
5. Salin **Client ID** dan **Client Secret** ke file `.env`.

### Mode Simulasi Google Sign-In (Non-Produksi)
- Jika `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, atau `GOOGLE_REDIRECT_URI` belum diisi dan `APP_ENV` bukan `production`, tombol **Google Sign-In** mengarahkan ke `/auth/google/simulate`.
- Halaman simulasi ditandai jelas sebagai **MODE SIMULASI PENGEMBANGAN** dan dinonaktifkan otomatis (`403`) apabila `APP_ENV=production`.

---

## 3. Penyiapan Admin Pertama & Kebijakan Hak Akses

- Seluruh admin memiliki hak akses yang sama (`role = 'admin'`, tidak ada role `super_admin`).
- **Admin pertama** disiapkan melalui database (seeder pengembangan [`database/seeders/DummyDataSeeder.php`](../database/seeders/DummyDataSeeder.php) atau query SQL dengan `password_hash()`).
- Admin berikutnya ditambahkan oleh admin yang sudah login melalui menu **Kelola Akun Admin** (`/admin/admins`).
- Seluruh aktivitas login, logout, pembuatan admin, perubahan status admin/pelanggan, serta aktivitas akun pelanggan dicatat ke tabel `audit_logs`.
