# PROJECT PROGRESS — UndangKu

## Status Proyek Terkini

- **Tahap Terakhir yang Berhasil**: Tahap 5 — Editor Undangan dan Live Preview (`Selesai`)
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
1. **Skema & Model Editor (`008_add_editor_fields.sql`)**
   - Menambahkan `invitations.package_id` (FK -> `packages`), `invitations.contact_info_json`, `invitations.translations_json`, serta `invitation_photos.file_size_bytes`.
   - Memperbarui [`Models\Invitation`](models/Invitation.php) dan [`Models\InvitationPhoto`](models/InvitationPhoto.php).
2. **Layanan Editor & Terjemahan Server-Side**
   - [`Services\InvitationEditorService`](services/InvitationEditorService.php): resolusi fasilitas paket (kapasitas foto, musik, cerita cinta, multi-sesi, maps) serta validasi ketat upload foto (maks. 5 foto, maks. 2 MB/foto, total maks. 10 MB, format JPG/JPEG/PNG/WebP melalui ekstensi + `finfo` + `getimagesize()`).
   - [`Services\TranslationService`](services/TranslationService.php): integrasi Google Cloud Translation API (ID → EN) di server + Mode Simulasi berlabel `[SIMULASI EN]` jika API key belum dikonfigurasi, tetap menyimpan konten asli Bahasa Indonesia dan memperbarui terjemahan saat hash sumber berubah.
3. **Controller, UI Split-Screen, & JS Auto Save (`InvitationEditorController`, `views/editor/edit.php`, `assets/js/editor.js`)**
   - Layout split-screen responsif: Form pengisian di sebelah kiri dan Live Preview di sebelah kanan dengan switcher Desktop / Mobile.
   - Pengisian nama pasangan & orang tua, kutipan pembuka, informasi kontak, cerita pasangan, multiple event sessions (tanggal, waktu, zona waktu, lokasi, alamat, link Google Maps), pemilihan & preview musik (Play/Pause), serta upload/preview/ganti/hapus/atur urutan foto.
   - Auto Save debounced (`POST /editor/{id}/autosave`) dengan indikator status penyimpanan (`Tersimpan`, `Menyimpan...`, `Gagal menyimpan`).
   - Penggantian paket sebelum checkout (`POST /editor/{id}/package`): fasilitas yang tidak tersedia otomatis dinonaktifkan, sementara data fasilitas lama tetap tersimpan aman di database.
   - Tanpa Undo/Redo, Version History, Reset Undangan, duplikasi konten, unduh PDF, maupun unduh foto ZIP.
4. **Dokumentasi Modul Editor**
   - Membuat [`docs/EDITOR_MODULE.md`](docs/EDITOR_MODULE.md).

---

## Fitur yang Belum Selesai (Tahap Berikutnya)

- Alur pemesanan (checkout), snapshot pesanan, penerapan voucher, dan unggah bukti pembayaran (adapter Google Cloud Storage).
- Verifikasi pembayaran oleh admin, notifikasi email Gmail SMTP transaksi, dan publikasi/aktivasi undangan (`/{slug}`).
- RSVP, buku tamu, dan amplop digital pada halaman undangan publik.
- Integrasi Google reCAPTCHA, blog publik, manajemen konten website, dan live chat CS.

---

## Error dan Solusi Selama Pengembangan

- Tidak ada error blocker pada implementasi Tahap 5; seluruh 18 asersi E2E (draft, Auto Save, multi-sesi, terjemahan ID→EN, ganti paket + preservasi data, serta validasi & perlindungan upload foto) lulus.

---

## Langkah Berikutnya

- Menunggu instruksi untuk **Tahap 6** sesuai PRD (alur checkout pemesanan, voucher, unggah bukti pembayaran GCS, dan verifikasi pembayaran admin).
