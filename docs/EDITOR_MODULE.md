# Dokumentasi Modul Editor Undangan & Live Preview

Modul Editor Undangan ([`Controllers\InvitationEditorController`](../controllers/InvitationEditorController.php)) memungkinkan pelanggan menyusun dan menyunting draft undangan digital secara interaktif sebelum proses checkout.

---

## 1. Arsitektur & Endpoint

| Method | Route | Fungsi |
|---|---|---|
| `POST` | `/editor/create` | Membuat draft undangan baru dari template aktif |
| `GET` | `/editor/{id}` | Membuka Editor (form kiri) & Live Preview (kanan) |
| `POST` | `/editor/{id}/save` | Menyimpan draft secara manual + sinkronisasi terjemahan |
| `POST` | `/editor/{id}/autosave` | Endpoint Auto Save JSON (debounced 1200ms dari `editor.js`) |
| `POST` | `/editor/{id}/package` | Mengganti paket sebelum checkout (`order_id IS NULL`) |
| `POST` | `/editor/{id}/photos` | Unggah foto galeri undangan |
| `POST` | `/editor/{id}/photos/reorder` | Mengatur urutan foto (`sort_order`) |
| `POST` | `/editor/{id}/photos/{photoId}/replace` | Mengganti file foto tertentu |
| `POST` | `/editor/{id}/photos/{photoId}/delete` | Menghapus foto beserta file lokalnya |

Seluruh route dilindungi oleh `AuthMiddleware`, `AuthorizeCustomerMiddleware`, `CsrfMiddleware` (pada POST), dan verifikasi kepemilikan `invitations.user_id`.

---

## 2. Validasi & Keamanan Upload Foto

Dikelola oleh [`Services\InvitationEditorService`](../services/InvitationEditorService.php):
- **Jumlah foto**: Maksimal **5 foto** per undangan (atau mengikuti batas `packages.max_photos` jika lebih kecil).
- **Ukuran per foto**: Maksimal **2 MB** (`2.097.152` byte).
- **Total ukuran**: Maksimal **10 MB** (`10.485.760` byte) per undangan.
- **Format**: Hanya `JPG`, `JPEG`, `PNG`, dan `WebP` yang lolos pemeriksaan ekstensi, `finfo(FILEINFO_MIME_TYPE)`, dan `getimagesize()`.
- **Penyimpanan**: `uploads/invitations/{invitation_id}/inv_<random>.<ext>` dengan proteksi `uploads/.htaccess` yang memblokir eksekusi PHP/CGI.

---

## 3. Integrasi Paket & Penggantian Paket Sebelum Checkout

- Selama `order_id IS NULL`, pelanggan dapat mengganti paket dari topbar editor.
- Editor membaca `package_features` (`music_module`, `love_story_module`, `multi_event_module`, `maps_module`, `photo_gallery_module`) dan `packages.max_photos`.
- Jika paket baru menonaktifkan suatu fasilitas, bagian form terkait otomatis dinonaktifkan di UI dan tidak ditimpa saat penyimpanan, sementara **data fasilitas lama tetap disimpan** di database.

---

## 4. Google Cloud Translation API (Server-Side ID -> EN)

Dikelola oleh [`Services\TranslationService`](../services/TranslationService.php):
- Variabel `.env`: `GOOGLE_TRANSLATE_API_KEY`.
- Konten asli Bahasa Indonesia tetap disimpan utuh pada kolom sumber (`title`, `opening_quote`, `love_story_json`, `invitation_events`).
- Saat konten sumber berubah (`source_hash` SHA-256 berbeda), server memanggil Google Cloud Translation API v2 (`source=id`, `target=en`) dan menyimpan hasilnya di `invitations.translations_json`.
- Jika `GOOGLE_TRANSLATE_API_KEY` belum diisi di `.env`, sistem otomatis menggunakan **Mode Simulasi** berlabel `[SIMULASI EN]`.
