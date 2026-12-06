# Panduan Penggunaan Pelanggan — UndangKu

1. **Registrasi, Verifikasi, & Login**
   - Daftar menggunakan email & password (verifikasi tautan email) atau gunakan **Google Sign-In**.
   - Login dilindungi verifikasi OTP 2FA melalui email. Fitur Lupa Password tersedia melalui token aman.
2. **Memilih Template & Paket**
   - Jelajahi katalog template (`/templates`), cari berdasarkan nama, filter kategori, urutkan harga/terbaru, coba demo interaktif, dan simpan ke favorit (`/dashboard/favorites`).
   - Pilih paket yang sesuai (`/packages`) untuk mulai membuat undangan.
3. **Editor Undangan & Live Preview (`/editor/{id}`)**
   - Isi data pasangan, beberapa sesi acara, tanggal/waktu, lokasi & Google Maps, cerita pasangan, kontak, pilih musik latar (Play/Pause), serta unggah hingga 5 foto (maks 2 MB/foto, total 10 MB).
   - Gunakan panel **Live Preview** (mode Desktop & Mobile). Perubahan tersimpan otomatis (**Auto Save**). Anda juga dapat mengganti paket sebelum checkout dengan tetap mempertahankan data yang sudah diisi.
4. **Checkout & Pembayaran (`/checkout/{id}`)**
   - Terapkan kode voucher jika ada, pilih metode pembayaran Transfer Bank atau QRIS, dan unggah bukti pembayaran (maks 2 MB) sebelum batas waktu 1x24 jam berakhir.
   - Pantau status pesanan & riwayat transaksi di `/dashboard/orders` dan `/dashboard/transactions`.
5. **Undangan Publik, Tamu, Perpanjangan, & Ulasan**
   - Setelah pembayaran disetujui admin, URL unik undangan (`/{slug}`) aktif untuk dibagikan ke tamu tanpa tamu harus login.
   - Tamu dapat mengisi RSVP (dengan batas waktu, kuota hadir, dan token pembaruan tanpa duplikasi), menulis ucapan di Buku Tamu (dilindungi reCAPTCHA), menyalin nomor rekening Amplop Digital, serta mengganti bahasa (`ID`/`EN`).
   - Ajukan perpanjangan masa aktif dari dashboard sebelum atau sesudah kedaluwarsa (`/invitations/{id}/renew`), dan berikan ulasan untuk pesanan berbayar di `/dashboard/reviews`.
6. **Bantuan Pelanggan**
   - Gunakan **Live Chat CS** pada jam operasional (Senin–Sabtu, 08:00–20:00 WIB) untuk percakapan real-time, atau hubungi admin kapan saja melalui tombol **WhatsApp** yang tersedia di seluruh halaman.
