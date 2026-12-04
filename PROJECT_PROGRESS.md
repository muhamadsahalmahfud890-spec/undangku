# PROJECT PROGRESS — UndangKu

## Status Proyek Terkini

- **Tahap Terakhir yang Berhasil**: Tahap 4 — Katalog, Template, dan Paket (`Selesai`)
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
1. **Skema & Model Katalog (`007_add_template_price_and_previews.sql`)**
   - Menambahkan kolom `templates.base_price` dan tabel `template_previews` (total **37 tabel** pada skema).
   - Membuat [`Models\TemplatePreview`](models/TemplatePreview.php), memperluas [`Models\Template`](models/Template.php) (`searchCatalog`, `findActiveBySlug`, `syncTags`), [`Models\TemplateCategory`](models/TemplateCategory.php) (urutan abjad), dan [`Models\Package`](models/Package.php) (`findAllActiveWithFeatures`).
2. **Frontend Katalog, Demo, Paket, & Favorit (`HomeController`, `CatalogController`)**
   - Homepage modern minimalis ([`views/home/index.php`](views/home/index.php)) dengan kategori abjad, template terbaru, dan daftar paket.
   - Katalog template (`/templates`) dengan pencarian nama (`?q=`), filter kategori abjad (`?category=`), serta pengurutan terbaru (`newest`), harga termurah ke termahal (`price_asc`), dan termahal ke termurah (`price_desc`).
   - Tag ditampilkan hanya sebagai label (bukan filter); tanpa featured manual; tanpa fitur perbandingan template.
   - Halaman detail template (`/templates/{slug}`) menampilkan galeri preview, tag label, serta status ketersediaan (template nonaktif tidak dapat dipesan).
   - Demo undangan interaktif read-only (`/templates/{slug}/demo`) menggunakan data contoh tanpa izin ubah data.
   - Halaman pemilihan paket (`/packages`) menampilkan harga, durasi aktif, batas kuota foto/undangan, dan daftar fasilitas paket.
   - Toggle favorit template (`POST /favorites/{id}/toggle`) bagi pengguna yang login, tersinkron dengan `/dashboard/favorites`.
3. **Panel Admin CRUD (`AdminTemplateController`, `AdminTaxonomyController`, `AdminPackageMusicController`)**
   - CRUD template, pengaturan status (`active`, `draft`, `archived`), dan pengelolaan gambar preview (upload aman JPG/PNG/WEBP atau URL) di `/admin/templates`.
   - CRUD kategori (urut abjad) dan tag label di `/admin/categories-tags`.
   - CRUD paket, harga, durasi aktif, serta pengelolaan fasilitas paket di `/admin/packages`.
   - CRUD & toggle status katalog musik di `/admin/music`.
   - Seluruh aksi admin tercatat di `audit_logs`.

---

## Fitur yang Belum Selesai (Tahap Berikutnya)

- Alur pemesanan (checkout), snapshot pesanan, penerapan voucher, dan unggah bukti pembayaran (adapter Google Cloud Storage).
- Verifikasi pembayaran oleh admin, notifikasi Gmail SMTP transaksi, dan aktivasi undangan otomatis.
- Builder undangan digital pelanggan, halaman undangan publik (`/{slug}`), RSVP, buku tamu, dan amplop digital.
- Integrasi Google reCAPTCHA, Google Cloud Translation API, blog publik, manajemen konten website, dan live chat CS.

---

## Error dan Solusi Selama Pengembangan

- Tidak ada error blocker pada Tahap 4; seluruh 30 asersi E2E dan impor `schema.sql` (`37` tabel) lulus pada eksekusi pertama.

---

## Langkah Berikutnya

- Menunggu instruksi untuk **Tahap 5** sesuai PRD (alur pemesanan, voucher, unggah bukti pembayaran GCS, dan verifikasi pembayaran admin).
