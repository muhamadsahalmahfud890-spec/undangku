# PROJECT PROGRESS — UndangKu

## Status Proyek Terkini

- **Tahap Terakhir yang Berhasil**: Tahap 10 — Integrasi, Pengujian, dan Deployment (`Selesai — Siap Staging / Menunggu Kredensial .env Production`)
- **Tanggal Pembaruan**: 2026-12-06
- **Lingkungan Terverifikasi**: Windows, XAMPP (PHP 8.2.12, Apache 2.4, MariaDB/MySQL 10.4.32), Git 2.49.0

---

## Fitur yang Sudah Selesai

### Tahap 1 — Analisis dan Persiapan Proyek (`Selesai`)
- Fondasi modular PHP Native, `.env`, `.htaccess`, PDO MySQL, routing, bilingual (`ID`/`EN`), error 404/500, `README.md` (commit `b3147f9`).

### Tahap 2 — Database dan Backend (`Selesai`)
- ERD & dokumentasi relasi, `database/schema.sql`, migrasi `001`–`005`, `DummyDataSeeder`, `Core\BaseModel`, dan 33 model PHP (commit `90b39f7`).

### Tahap 3 — Autentikasi dan Dashboard (`Selesai`)
- Migrasi `006`, CSRF, progressive rate limiting, Gmail SMTP & Google Sign-In adapter (+ mode simulasi jelas), 2FA OTP, auth pelanggan & admin setara, dashboard pelanggan & admin, serta audit log (commit `249b44a`).

### Tahap 4 — Katalog, Template, dan Paket (`Selesai`)
- Migrasi `007`, homepage, katalog template (cari nama, filter kategori abjad, urut terbaru/harga), detail template, demo interaktif read-only, pemilihan paket, favorit, serta panel admin CRUD template/preview/kategori/tag/paket/musik (commit `476f839`).

### Tahap 5 — Editor Undangan dan Live Preview (`Selesai`)
- Migrasi `008`, layout split-screen form & Live Preview (Desktop/Mobile), Auto Save debounced, multiple event sessions, validasi & upload foto (maks 5 foto, 2 MB/foto, total 10 MB), musik Play/Pause, ganti paket sebelum checkout + preservasi data lama, serta Google Cloud Translation API ID→EN server-side (+ mode simulasi) (commit `5b094a2`).

### Tahap 6 — Checkout dan Pembayaran (`Selesai`)
- Migrasi `009`, checkout IDR, voucher fixed/percentage, batas bayar 1x24 jam (`expired` permanen), bukti bayar privat GCS/lokal dev, countdown, verifikasi admin, email & notifikasi awal, QRIS/bank, riwayat transaksi (commit `c1cc6e1`).

### Tahap 7 — Undangan Publik dan Fitur Tamu (`Selesai`)
1. **Skema & Model (`010_add_guest_features_renewal_and_retention.sql`)**
   - Menambahkan `invitations.rsvp_deadline`, `invitations.rsvp_max_guests`, `invitations.purge_after`, `rsvps.verification_token_hash`, serta `orders.order_type` (`initial`|`renewal`) dan `orders.renewal_invitation_id`.
2. **Halaman Undangan Publik (`PublicInvitationController`, `views/public/invitation.php`, `views/public/expired.php`)**
   - URL unik berbasis slug (`/{slug}`) yang aktif hanya setelah pembayaran disetujui, tanpa mengharuskan tamu login.
   - Menampilkan informasi pasangan, beberapa sesi acara, countdown acara, galeri foto, musik latar Play/Pause, cerita pasangan, Google Maps, kontak, amplop digital + tombol salin rekening, serta pilihan bahasa Indonesia & Inggris.
   - Halaman kedaluwarsa (`expired.php`) saat melewati masa aktif; tanpa QR Code, tanpa tombol share otomatis, tanpa unduh PDF.
3. **RSVP & Buku Tamu + reCAPTCHA (`RsvpService`, `RecaptchaService`)**
   - RSVP mendukung batas waktu, kuota maksimum tamu hadir (pilihan Tidak Hadir tetap tersedia saat kuota penuh), serta update RSVP menggunakan token verifikasi aman (`rsvp_token` SHA-256) tanpa membuat data ganda.
   - Buku tamu ditampilkan otomatis dengan proteksi spam (honeypot + progressive rate limit) serta Google reCAPTCHA (+ mode simulasi non-produksi jika kunci `.env` kosong).
4. **Perpanjangan Masa Aktif & Retensi Soft Delete 30 Hari (`RenewalController`, `InvitationLifecycleService`, `AdminInvitationController`)**
   - Pelanggan dapat mengajukan perpanjangan masa aktif (`/invitations/{id}/renew`), memantau status perpanjangan di dashboard, dan setelah disetujui admin URL yang sama aktif kembali (durasi ditambahkan setelah periode lama jika belum expired, atau mulai saat persetujuan jika sudah expired; tanpa notifikasi khusus).
   - Soft delete oleh pelanggan langsung menonaktifkan URL publik dan menyimpan data selama 30 hari (`purge_after`); admin dapat memulihkan atau menghapus permanen setelah melewati masa retensi (`/admin/invitations/deleted`).

### Tahap 8 — CMS dan Pengelolaan Konten (`Selesai`)
1. **Skema & Model (`011_add_cms_seo_banners_and_how_to_order.sql`)**
   - Menambahkan kolom SEO (`seo_title_id`, `seo_title_en`, `meta_description_id`, `meta_description_en`) pada `blog_articles`, serta tabel `announcement_banners` dan `how_to_order_steps`, lengkap dengan `Models\AnnouncementBanner` dan `Models\HowToOrderStep`.
2. **Halaman CMS Bilingual, FAQ Statis, Contact Us, & How to Order (`CmsPublicController`, `AdminCmsController`)**
   - Admin mengelola halaman bilingual (`ID`/`EN`) untuk **About Us** (`/about`), **Terms & Conditions** (`/terms`), **Privacy Policy** (`/privacy`), daftar informasi kontak (`/contact`), serta langkah **How to Order** (`/how-to-order`) dengan upload gambar dan urutan langkah.
   - **FAQ** (`/faq`) dibuat statis oleh developer dan tidak dikelola admin.
   - Form **Contact Us** mewajibkan nama, WhatsApp, email valid, pesan, serta verifikasi Google reCAPTCHA (+ mode simulasi non-produksi), hanya mengirim email ke admin aktif (tanpa email konfirmasi ke pengunjung), dan menampilkan notifikasi sukses.
3. **Banner Pengumuman Terjadwal (`AnnouncementBanner`, `views/layouts/main.php`, `/admin/banners`)**
   - Admin mengatur judul & isi bilingual (`ID`/`EN`) beserta rentang tanggal (`starts_at`–`ends_at`). Banner tampil otomatis selama periode aktif, tidak dapat ditutup pengunjung, tidak mengirim email pengumuman, dan hilang otomatis setelah melewati `ends_at`.
4. **Blog, Kategori, & SEO (`AdminCmsController`, `CmsPublicController`)**
   - Manajemen kategori & artikel blog bilingual (`ID`/`EN`) dengan upload cover, status `draft`/`published`, pencarian judul (`/blog?q=...`), filter kategori (`/blog?category=...`), serta `seo_title`, `meta_description`, dan `slug` URL. Tanpa fitur komentar dan tanpa newsletter.
5. **Review Pelanggan & Moderasi (`CustomerDashboardController`, `AdminCmsController`)**
   - Hanya pelanggan dengan pesanan berstatus `paid` yang dapat mengirim ulasan & rating (`1`–`5`) melalui `/dashboard/reviews`; admin menyetujui/menyembunyikan ulasan lewat `/admin/reviews`, dan hanya ulasan yang disetujui (`is_published = 1`) yang tampil di `/reviews`.

### Tahap 9 — Customer Service dan Notifikasi (`Selesai`)
1. **Skema & Jadwal Default (`012_add_stage9_support_and_email_logs.sql`)**
   - Menambahkan `live_chat_conversations.guest_token_hash`, `live_chat_conversations.reopened_at`, `invitations.reminder_7d_sent_at`, `invitations.reminder_3d_sent_at`, tabel `email_logs`, serta seed jadwal default CS (Senin–Sabtu `08:00–20:00 WIB`, Minggu Offline).
2. **Live Chat Real-Time (`LiveChatService`, `LiveChatController`, `AdminSupportController`, `assets/js/live-chat.js`)**
   - Transport real-time menggunakan **Server-Sent Events (SSE)** (`/chat/stream`, `/admin/chat/stream`) tanpa refresh halaman dan kompatibel dengan XAMPP/Shared Hosting, plus adapter opsional **Pusher Channels** melalui `.env` (`docs/LIVE_CHAT_INTEGRATION.md`).
   - Pelanggan melihat riwayat 30 hari, status `Menunggu Balasan` (`waiting_admin`), dapat mengakhiri percakapan hanya setelah admin membalas, dan membuka kembali percakapan dengan riwayat yang sama.
   - Semua admin melihat semua percakapan (`/admin/chat`), mencari berdasarkan nama/isi pesan, memfilter status & tanggal, membalas, dan menutup percakapan — tanpa penugasan, tanpa penghapusan percakapan, tanpa chatbot AI, dan tanpa rating.
3. **Jadwal Layanan, Hari Libur, & WhatsApp Global (`SupportScheduleService`, `/admin/support`)**
   - Live Chat otomatis tutup di luar jam operasional, pada hari Minggu (`Minggu Offline`), dan pada hari libur nasional/khusus (`holidays`).
   - Tombol WhatsApp mengambang tersedia di semua halaman dengan nomor & pesan otomatis yang dapat diubah admin.
4. **Email & Notification Service (`MailService`, `NotificationService`, `database/send_reminders.php`)**
   - Template email HTML profesional via Gmail SMTP (+ mode simulasi) dengan pencatatan status pengiriman & kegagalan SMTP ke `email_logs`.
   - Pengingat masa aktif 7 hari dan 3 hari (email + notifikasi dashboard) tanpa duplikasi, melengkapi notifikasi verifikasi, reset password, OTP, serta persetujuan/penolakan & status pembayaran awal.

### Tahap 10 — Integrasi, Pengujian, dan Deployment (`Selesai`)
1. **Konfigurasi Production & CLI Admin**
   - Menambahkan [.env.production.example](.env.production.example) dan memperbarui [.gitignore](.gitignore) agar file backup & runtime tidak masuk Git.
   - Menambahkan [database/create_admin.php](database/create_admin.php) untuk pembuatan admin pertama di server production.
2. **Dokumentasi Lengkap**
   - [docs/DEPLOYMENT_GUIDE.md](docs/DEPLOYMENT_GUIDE.md): instalasi Shared Hosting, `.env` production, SQL production, Gmail SMTP, Google OAuth, Google Cloud Translation, Google Cloud Storage, Google reCAPTCHA, domain & SSL, cron job, backup & restore, serta pembuatan admin pertama.
   - [docs/ADMIN_GUIDE.md](docs/ADMIN_GUIDE.md), [docs/CUSTOMER_GUIDE.md](docs/CUSTOMER_GUIDE.md), dan [README.md](README.md) final.
3. **Pengujian Menyeluruh (Stage 10 Suite)**
   - **Database & Backup/Restore**: `schema.sql` (`41` tabel), migrasi `001`–`012` idempoten, integritas referensial (`0` orphan), serta uji backup `mysqldump` dan restore ke database `undangku_restore_test` (`RESTORED_TABLES=41`).
   - **Security, Integration, Regression & Functional**: 33/33 asersi lulus (`ALL_STAGE10_E2E_PASSED Assertions=33`), mencakup blokir HTTP ke `.env`/`core/`/`logs/`/`database/`, security headers, proteksi CSRF, kontrol akses customer/admin, penolakan file PHP berkedok `.jpg`, seluruh halaman publik, pergantian bahasa `ID`/`EN`, alur penuh order–checkout–approve–publik–soft delete–restore, serta CLI `create_admin.php` & `send_reminders.php`.

---

## Checklist Kesiapan Produksi

- [x] Seluruh modul Tahap 1–9 terintegrasi dan lulus pengujian E2E & regresi.
- [x] Struktur database (`41` tabel), migrasi `001`–`012`, dan prosedur backup/restore terverifikasi.
- [x] Proteksi keamanan `.htaccess`, CSRF, rate limiting, upload validation, dan session security aktif.
- [x] Dokumentasi deployment, admin, dan pelanggan tersedia lengkap.
- [ ] **Konfigurasi Kredensial Eksternal Production (`.env` Server)**: `MAIL_*` (Gmail SMTP), `GOOGLE_*` (OAuth & Translation), `GCS_*` (Private Bucket), `RECAPTCHA_*`, dan `PUSHER_*` (opsional) masih kosong di lingkungan dev lokal dan wajib diisi pada `.env` server production sebelum go-live.

---

## Langkah Berikutnya

- Deploy ke server Shared Hosting / VPS mengikuti [docs/DEPLOYMENT_GUIDE.md](docs/DEPLOYMENT_GUIDE.md), isi seluruh kredensial layanan eksternal pada `.env` production, buat admin pertama dengan `php database/create_admin.php`, lalu lakukan smoke test akhir di domain HTTPS aktif.
