# ERD & Dokumentasi Relasi Database — UndangKu

Dokumen ini menjelaskan rancangan Entity Relationship Diagram (ERD), struktur 35 tabel MySQL/MariaDB (`InnoDB`, `utf8mb4_unicode_ci`), relasi foreign key, indeks pencarian, serta aturan snapshot transaksi dan soft delete.

---

## 1. Entity Relationship Diagram (Mermaid)

```mermaid
erDiagram
    users ||--o{ user_verifications : "has"
    users ||--o{ otp_tokens : "requests"
    users ||--o{ orders : "places"
    users ||--o{ payment_transactions : "initiates"
    users ||--o{ payment_proofs : "uploads"
    users ||--o{ invitations : "owns"
    users ||--o{ reviews : "writes"
    users ||--o{ favorites : "bookmarks"
    users ||--o{ notifications : "receives"
    users ||--o{ live_chat_conversations : "starts"
    users ||--o{ live_chat_messages : "sends"

    admins ||--o{ orders : "verifies"
    admins ||--o{ payment_transactions : "verifies"
    admins ||--o{ payment_proofs : "reviews"
    admins ||--o{ reviews : "moderates"
    admins ||--o{ notifications : "receives"
    admins ||--o{ website_contents : "updates"
    admins ||--o{ blog_articles : "authors"
    admins ||--o{ live_chat_conversations : "assigned"
    admins ||--o{ live_chat_messages : "replies"

    template_categories ||--o{ templates : "groups"
    templates ||--o{ template_tag_map : "tagged"
    template_tags ||--o{ template_tag_map : "maps"
    templates ||--o{ orders : "selected_in"
    templates ||--o{ order_items : "snapshotted_in"
    templates ||--o{ invitations : "renders"
    templates ||--o{ reviews : "reviewed_on"
    templates ||--o{ favorites : "favorited_in"

    packages ||--o{ package_features : "includes"
    packages ||--o{ orders : "ordered_in"
    packages ||--o{ order_items : "snapshotted_in"

    vouchers ||--o{ orders : "discounts"

    orders ||--o{ order_items : "contains"
    orders ||--o{ payment_transactions : "paid_via"
    orders ||--o{ payment_proofs : "documented_by"
    orders ||--o| invitations : "activates"
    orders ||--o{ reviews : "linked_to"

    payment_transactions ||--o{ payment_proofs : "has_proofs"

    music_catalog ||--o{ invitations : "plays_in"

    invitations ||--o{ invitation_events : "schedules"
    invitations ||--o{ invitation_photos : "displays"
    invitations ||--o{ rsvps : "collects"
    invitations ||--o{ guestbook_entries : "receives"
    invitations ||--o{ digital_envelopes : "offers"

    blog_categories ||--o{ blog_articles : "categorizes"

    live_chat_conversations ||--o{ live_chat_messages : "contains"
```

---

## 2. Daftar Lengkap Tabel & Relasi

### A. Autentikasi, Pengguna, & Admin
| No | Tabel | Primary Key | Foreign Key | Unique / Index Penting | Soft Delete |
|---|---|---|---|---|---|
| 1 | `users` | `id` | — | `UQ(uuid)`, `UQ(email)`, `UQ(google_id)`, `IDX(phone)`, `IDX(status)` | Ya (`deleted_at`) |
| 2 | `admins` | `id` | — | `UQ(email)`, `IDX(role, is_active)` | Ya (`deleted_at`) |
| 3 | `user_verifications` | `id` | `user_id -> users(id) CASCADE` | `UQ(token_hash)`, `IDX(expires_at)` | Tidak |
| 4 | `otp_tokens` | `id` | `user_id -> users(id) CASCADE` | `IDX(identifier, purpose)`, `IDX(expires_at)` | Tidak |

### B. Katalog Tema, Paket, Musik, & Voucher
| No | Tabel | Primary Key | Foreign Key | Unique / Index Penting | Soft Delete |
|---|---|---|---|---|---|
| 5 | `template_categories` | `id` | — | `UQ(slug)`, `IDX(is_active, sort_order)` | Ya |
| 6 | `templates` | `id` | `category_id -> template_categories(id) RESTRICT` | `UQ(code)`, `UQ(slug)`, `IDX(status, is_featured)` | Ya |
| 7 | `template_tags` | `id` | — | `UQ(slug)` | Tidak |
| 8 | `template_tag_map` | `(template_id, tag_id)` | `template_id -> templates(id) CASCADE`, `tag_id -> template_tags(id) CASCADE` | `IDX(tag_id)` | Tidak |
| 9 | `packages` | `id` | — | `UQ(code)`, `UQ(slug)`, `IDX(status, sort_order)` | Ya |
| 10 | `package_features` | `id` | `package_id -> packages(id) CASCADE` | `UQ(package_id, feature_key)` | Tidak |
| 11 | `music_catalog` | `id` | — | `IDX(genre, is_active)` | Ya |
| 12 | `vouchers` | `id` | — | `UQ(code)`, `IDX(is_active, starts_at, ends_at)` | Ya |

### C. Pemesanan & Pembayaran
| No | Tabel | Primary Key | Foreign Key | Unique / Index Penting | Soft Delete |
|---|---|---|---|---|---|
| 13 | `orders` | `id` | `user_id -> users(id) RESTRICT`, `package_id -> packages(id) SET NULL`, `template_id -> templates(id) SET NULL`, `voucher_id -> vouchers(id) SET NULL`, `verified_by_admin_id -> admins(id) SET NULL` | `UQ(order_number)`, `IDX(user_id, status)`, `IDX(expires_at)` | Ya |
| 14 | `order_items` | `id` | `order_id -> orders(id) CASCADE`, `package_id -> packages(id) SET NULL`, `template_id -> templates(id) SET NULL` | `IDX(order_id)` | Tidak |
| 15 | `payment_transactions` | `id` | `order_id -> orders(id) CASCADE`, `user_id -> users(id) RESTRICT`, `verified_by_admin_id -> admins(id) SET NULL` | `UQ(transaction_code)`, `IDX(order_id, status)` | Tidak |
| 16 | `payment_proofs` | `id` | `payment_transaction_id -> payment_transactions(id) CASCADE`, `order_id -> orders(id) CASCADE`, `uploaded_by_user_id -> users(id) RESTRICT`, `reviewed_by_admin_id -> admins(id) SET NULL` | `IDX(order_id, verification_status)` | Tidak |

> **Kebijakan Snapshot Pesanan:**
> Tabel `order_items` menyimpan `item_name_snapshot`, `template_name_snapshot`, `unit_price_snapshot`, `total_price_snapshot`, `duration_days_snapshot`, dan `features_snapshot_json` saat pesanan dibuat. Perubahan harga atau fasilitas paket di masa depan tidak mengubah histori pesanan lama.

### D. Undangan Digital & Interaksi Tamu
| No | Tabel | Primary Key | Foreign Key | Unique / Index Penting | Soft Delete |
|---|---|---|---|---|---|
| 17 | `invitations` | `id` | `order_id -> orders(id) SET NULL`, `user_id -> users(id) CASCADE`, `template_id -> templates(id) RESTRICT`, `music_id -> music_catalog(id) SET NULL` | `UQ(slug)`, `IDX(user_id, status)`, `IDX(expires_at)` | Ya |
| 18 | `invitation_events` | `id` | `invitation_id -> invitations(id) CASCADE` | `IDX(invitation_id, event_date)` | Tidak |
| 19 | `invitation_photos` | `id` | `invitation_id -> invitations(id) CASCADE` | `IDX(invitation_id, photo_type, sort_order)` | Tidak |
| 20 | `rsvps` | `id` | `invitation_id -> invitations(id) CASCADE` | `IDX(invitation_id, attendance_status)` | Tidak |
| 21 | `guestbook_entries` | `id` | `invitation_id -> invitations(id) CASCADE` | `IDX(invitation_id, is_approved)` | Ya |
| 22 | `digital_envelopes` | `id` | `invitation_id -> invitations(id) CASCADE` | `IDX(invitation_id, is_active, sort_order)` | Tidak |
| 23 | `reviews` | `id` | `user_id -> users(id) CASCADE`, `template_id -> templates(id) SET NULL`, `order_id -> orders(id) SET NULL`, `moderated_by_admin_id -> admins(id) SET NULL` | `IDX(template_id, is_published)` | Ya |
| 24 | `favorites` | `id` | `user_id -> users(id) CASCADE`, `template_id -> templates(id) CASCADE` | `UQ(user_id, template_id)` | Tidak |

### E. Konten, Notifikasi, Live Chat, Operasional CS, & Audit
| No | Tabel | Primary Key | Foreign Key | Unique / Index Penting | Soft Delete |
|---|---|---|---|---|---|
| 25 | `notifications` | `id` | `user_id -> users(id) CASCADE`, `admin_id -> admins(id) CASCADE` | `IDX(user_id, is_read)`, `IDX(admin_id, is_read)` | Tidak |
| 26 | `website_contents` | `id` | `updated_by_admin_id -> admins(id) SET NULL` | `UQ(section_key, content_key)` | Tidak |
| 27 | `blog_categories` | `id` | — | `UQ(slug)`, `IDX(is_active)` | Ya |
| 28 | `blog_articles` | `id` | `category_id -> blog_categories(id) RESTRICT`, `author_admin_id -> admins(id) SET NULL` | `UQ(slug)`, `IDX(category_id, status)`, `IDX(published_at)` | Ya |
| 29 | `contact_information` | `id` | — | `IDX(contact_type, is_active, sort_order)` | Tidak |
| 30 | `live_chat_conversations` | `id` | `user_id -> users(id) SET NULL`, `assigned_admin_id -> admins(id) SET NULL` | `UQ(conversation_code)`, `IDX(status, last_message_at)` | Tidak |
| 31 | `live_chat_messages` | `id` | `conversation_id -> live_chat_conversations(id) CASCADE`, `sender_user_id -> users(id) SET NULL`, `sender_admin_id -> admins(id) SET NULL` | `IDX(conversation_id, is_read)` | Tidak |
| 32 | `customer_service_schedules` | `id` | — | `UQ(day_of_week)` | Tidak |
| 33 | `holidays` | `id` | — | `UQ(holiday_date)` | Tidak |
| 34 | `audit_logs` | `id` | — | `IDX(actor_type, actor_id)`, `IDX(entity_type, entity_id)`, `IDX(action)`, `IDX(created_at)` | Tidak |
| 35 | `schema_migrations` | `id` | — | `UQ(migration)` | Tidak |

---

## 3. Cara Menjalankan Migrasi & Seeder

### Opsi 1 — Melalui phpMyAdmin (Shared Hosting / XAMPP)
1. Buka `http://localhost/phpmyadmin`.
2. Klik tab **Import**.
3. Pilih file `database/schema.sql`, lalu jalankan impor.

### Opsi 2 — Melalui CLI PHP (Pengembangan Lokal)
```powershell
php database/migrate.php
php database/seed.php
```
