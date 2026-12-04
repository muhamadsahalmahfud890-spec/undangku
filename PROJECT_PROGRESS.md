# PROJECT PROGRESS — UndangKu

## Status Proyek Terkini

- **Tahap Terakhir yang Berhasil**: Tahap 6 — Checkout dan Pembayaran (`Selesai`)
- **Tanggal Pembaruan**: 2026-12-04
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
1. **Skema & Model Saluran Pembayaran (`009_create_payment_channels.sql`)**
   - Menambahkan tabel `payment_channels` (`bank_transfer` & `qris`) beserta [`Models\PaymentChannel`](models/PaymentChannel.php) (total **38 tabel** pada skema).
2. **Layanan Checkout, Voucher, Storage Privat, & Verifikasi Pembayaran**
   - [`Services\VoucherService`](services/VoucherService.php): validasi voucher (diskon nominal tetap & persentase, batas penggunaan, masa berlaku, minimal transaksi, 1 voucher per pesanan).
   - [`Services\CheckoutService`](services/CheckoutService.php): perhitungan total IDR, pembuatan pesanan dengan batas waktu **1x24 jam**, snapshot harga & fasilitas pada `order_items`, dan transaksi awal `payment_transactions` (tanpa notifikasi ke admin saat pesanan masuk).
   - [`Services\StorageService`](services/StorageService.php): validasi bukti pembayaran (maks. 2 MB, JPG/JPEG/PNG/WebP via ekstensi + `finfo` + `getimagesize()`), penyimpanan privat di **Google Cloud Storage** atau **Adapter Lokal Development** (`storage/private/payment_proofs/`, berlabel belum production-ready).
   - [`Services\PaymentVerificationService`](services/PaymentVerificationService.php): auto-expire pesanan melewati 1x24 jam (`expired` permanen tidak dapat diaktifkan kembali), persetujuan pembayaran yang memicu publikasi undangan (`status = 'published'`), penolakan pembayaran dengan alasan, serta pengiriman email & notifikasi dashboard kepada pelanggan.
3. **Controller & Tampilan Pelanggan (`CheckoutController`, `CustomerDashboardController`)**
   - Ringkasan pesanan & checkout (`/checkout/{id}`), halaman pembayaran + countdown 1x24 jam + instruksi transfer bank/QRIS + upload bukti (`/orders/{orderNumber}/pay`), proxy aman bukti pembayaran milik sendiri (`/payment-proofs/{id}`), dan riwayat transaksi + notifikasi (`/dashboard/transactions`).
4. **Controller & Tampilan Admin (`AdminPaymentController`)**
   - Manajemen pesanan & pemeriksaan bukti privat (`/admin/orders`, `/admin/orders/{id}`, `/admin/payment-proofs/{id}`), persetujuan & penolakan pembayaran, riwayat transaksi (`/admin/transactions`), pengelolaan QRIS & rekening bank (`/admin/qris`), serta pengelolaan voucher (`/admin/vouchers`).

---

## Fitur yang Belum Selesai (Tahap Berikutnya)

- Halaman undangan digital publik (`/{slug}`) beserta fitur RSVP, buku tamu, dan amplop digital.
- Integrasi Google reCAPTCHA pada form publik (registrasi, login, lupa password, RSVP, buku tamu).
- Blog publik & manajemen artikel/kategori blog admin, manajemen konten website, informasi kontak, serta live chat CS (beserta jadwal CS & hari libur).

---

## Error dan Solusi Selama Pengembangan

- Tidak ada error blocker pada Tahap 6; seluruh 31 asersi E2E (perhitungan total, voucher valid/tidak valid, upload bukti & keamanan proxy privat, batas waktu 1x24 jam expired permanen, persetujuan & publikasi undangan, penolakan & email/notifikasi pelanggan) lulus pada eksekusi pertama.

---

## Langkah Berikutnya

- Menunggu instruksi untuk **Tahap 7** sesuai PRD (halaman undangan publik, RSVP, buku tamu, amplop digital, atau modul PRD berikutnya).
