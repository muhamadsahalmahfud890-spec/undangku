# Dokumentasi Integrasi Layanan Pelanggan & Notifikasi — UndangKu

## 1. Evaluasi Kompatibilitas Shared Hosting untuk Live Chat Real-Time

Sebagian besar layanan **Shared Hosting PHP/Apache** (cPanel/DirectAdmin/LiteSpeed) tidak mengizinkan proses daemon long-running seperti WebSocket server (`ws://` / Ratchet / Node.js) maupun pembukaan port TCP kustom selain `80`/`443`.

Untuk memenuhi kebutuhan **real-time tanpa refresh halaman** secara penuh di XAMPP maupun Shared Hosting:
1. **Transport Bawaan — Server-Sent Events (SSE) (`GET /chat/stream` & `GET /admin/chat/stream`)**:
   - Berjalan di atas HTTPS standar (`Content-Type: text/event-stream`) menggunakan `EventSource` di browser.
   - Menggunakan `session_write_close()` sebelum loop streaming agar lock session PHP tidak memblokir request paralel pengguna.
   - Mendorong pesan baru dan perubahan status percakapan secara langsung tanpa reload halaman dan bukan polling interval panjang.
2. **Adapter Opsional Pihak Ketiga — Pusher Channels (Direkomendasikan untuk Shared Hosting High-Traffic)**:
   - Jika paket Shared Hosting membatasi waktu eksekusi PHP (`max_execution_time` sangat ketat) atau jumlah worker PHP-FPM, aktifkan Pusher Channels melalui `.env`:
     ```env
     PUSHER_APP_ID=
     PUSHER_KEY=
     PUSHER_SECRET=
     PUSHER_CLUSTER=ap1
     ```
   - `Services\LiveChatService` otomatis memicu event REST API Pusher (`chat-{conversationId}`) ketika ketiga variabel di atas terisi.

## 2. Konfigurasi Gmail SMTP (Email Service)

Atur kredensial pada `.env` (jangan pernah menaruh password SMTP di frontend atau repositori Git):
```env
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=akun-anda@gmail.com
MAIL_PASSWORD=app-password-16-digit
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=akun-anda@gmail.com
MAIL_FROM_NAME="UndangKu"
```
- Jika kredensial SMTP kosong, `Services\MailService` otomatis menggunakan **Mode Simulasi** (`logs/mail_simulation.log`).
- Setiap percobaan pengiriman email (berhasil maupun gagal koneksi/autentikasi SMTP) dicatat ke tabel `email_logs` dan dapat dipantau admin pada `/admin/support`.

## 3. Penjadwalan Pengingat Masa Aktif Undangan (7 Hari & 3 Hari)

Tambahkan cron job pada cPanel / Task Scheduler (misalnya setiap jam):
```bash
php /path/to/undangku/database/send_reminders.php
```
Script ini memanggil `Services\NotificationService::sendExpiryReminders()` untuk mengirim email dan notifikasi dashboard pada H-7 (`reminder_7d_sent_at`) dan H-3 (`reminder_3d_sent_at`) tanpa duplikasi.
