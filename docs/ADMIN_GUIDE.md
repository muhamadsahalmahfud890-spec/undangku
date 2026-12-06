# Panduan Penggunaan Admin — UndangKu

1. **Login & Keamanan 2FA**
   - Akses `/admin/login`, masukkan email dan password admin, lalu masukkan kode OTP 6 digit yang dikirim ke email admin.
   - Semua admin memiliki hak akses setara. Admin dapat menambahkan atau menonaktifkan akun admin lain serta memantau audit log aktivitas.
2. **Manajemen Pesanan & Verifikasi Pembayaran (`/admin/orders`, `/admin/transactions`)**
   - Periksa bukti pembayaran yang diunggah pelanggan (disimpan privat).
   - Klik **Setujui** untuk mengaktifkan pesanan & menerbitkan URL undangan unik pelanggan (atau memperpanjang masa aktif pada pesanan perpanjangan), atau **Tolak** dengan catatan alasan. Pelanggan otomatis menerima email dan notifikasi dashboard.
   - Pengaturan rekening bank, QRIS (`/admin/qris`), dan voucher diskon (`/admin/vouchers`) tersedia pada menu samping.
3. **Katalog Template, Kategori, Tag, Paket, & Musik**
   - Kelola template, gambar preview, status aktif/nonaktif, kategori, tag, paket beserta fasilitas & durasinya, serta katalog musik latar.
4. **Retensi Undangan Dihapus (`/admin/invitations/deleted`)**
   - Undangan yang dihapus pelanggan (soft delete) disimpan selama 30 hari. Admin dapat memulihkan atau membersihkan permanen setelah masa retensi berakhir.
5. **CMS, Banner, Blog & SEO, serta Review (`/admin/cms`, `/admin/banners`, `/admin/blog`, `/admin/reviews`)**
   - Kelola konten bilingual (`ID`/`EN`) untuk About Us, Terms & Conditions, Privacy Policy, kontak, dan langkah How to Order.
   - Atur banner pengumuman terjadwal (`starts_at`–`ends_at`).
   - Kelola kategori blog, artikel, cover, status draft/published, serta SEO Title & Meta Description.
   - Moderasi ulasan pelanggan (`Tampilkan` / `Sembunyikan`).
6. **Live Chat CS, Jadwal, Hari Libur, & WhatsApp (`/admin/chat`, `/admin/support`)**
   - Semua admin dapat melihat dan membalas semua percakapan Live Chat, mencari berdasarkan nama/isi pesan, memfilter status/tanggal, dan mengakhiri percakapan (tanpa penghapusan riwayat).
   - Atur jam operasional Senin–Sabtu (Minggu otomatis tutup penuh), tambah hari libur nasional/khusus, ubah nomor & pesan otomatis WhatsApp, serta pantau log pengiriman email (`email_logs`).
