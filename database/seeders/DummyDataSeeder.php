<?php

declare(strict_types=1);

namespace Database\Seeders;

use Core\Database;
use PDO;

/**
 * Seeder data dummy untuk pengembangan dan pengujian lokal.
 * CATATAN: Seluruh nominal, durasi, akun, dan domain pada seeder ini adalah data dummy uji coba,
 * bukan konfigurasi produksi.
 */
final class DummyDataSeeder
{
    public function run(): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $userId = $this->seedUser($pdo);
            $adminId = $this->seedAdmin($pdo);
            $this->seedUserVerificationAndOtp($pdo, $userId);

            [$categoryId, $templateId] = $this->seedTemplates($pdo);
            $packageId = $this->seedPackages($pdo);
            $musicId = $this->seedMusic($pdo);
            $voucherId = $this->seedVoucher($pdo);

            $orderId = $this->seedOrderAndPayment($pdo, $userId, $adminId, $packageId, $templateId, $voucherId);
            $invitationId = $this->seedInvitationAndGuestModules($pdo, $orderId, $userId, $templateId, $musicId, $adminId);
            $this->seedContentSupportAndAudit($pdo, $userId, $adminId, $invitationId, $orderId);

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private function seedUser(PDO $pdo): int
    {
        $email = 'user.dummy@example.test';
        $existing = $this->findIdByColumn($pdo, 'users', 'email', $email);
        if ($existing !== null) {
            return $existing;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO users (uuid, full_name, email, phone, password_hash, auth_provider, preferred_lang, email_verified_at, status)
             VALUES (:uuid, :full_name, :email, :phone, :password_hash, :auth_provider, :preferred_lang, NOW(), :status)'
        );
        $stmt->execute([
            'uuid' => '00000000-0000-4000-8000-000000000001',
            'full_name' => 'Pengguna Uji (Dummy)',
            'email' => $email,
            'phone' => '080000000001',
            'password_hash' => password_hash('DummyPass#123', PASSWORD_DEFAULT),
            'auth_provider' => 'local',
            'preferred_lang' => 'id',
            'status' => 'active',
        ]);

        return (int) $pdo->lastInsertId();
    }

    private function seedAdmin(PDO $pdo): int
    {
        $email = 'admin.dummy@example.test';
        $existing = $this->findIdByColumn($pdo, 'admins', 'email', $email);
        if ($existing !== null) {
            return $existing;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO admins (name, email, password_hash, role, is_active)
             VALUES (:name, :email, :password_hash, :role, :is_active)'
        );
        $stmt->execute([
            'name' => 'Admin Uji (Dummy)',
            'email' => $email,
            'password_hash' => password_hash('DummyAdmin#123', PASSWORD_DEFAULT),
            'role' => 'admin',
            'is_active' => 1,
        ]);

        return (int) $pdo->lastInsertId();
    }

    private function seedUserVerificationAndOtp(PDO $pdo, int $userId): void
    {
        $tokenHash = hash('sha256', 'dummy-verification-token-001');
        if ($this->findIdByColumn($pdo, 'user_verifications', 'token_hash', $tokenHash) === null) {
            $pdo->prepare(
                'INSERT INTO user_verifications (user_id, verification_type, token_hash, expires_at, verified_at)
                 VALUES (:user_id, :type, :token_hash, DATE_ADD(NOW(), INTERVAL 1 DAY), NOW())'
            )->execute([
                'user_id' => $userId,
                'type' => 'email',
                'token_hash' => $tokenHash,
            ]);
        }

        $existsOtp = Database::query(
            'SELECT id FROM otp_tokens WHERE user_id = :user_id AND purpose = :purpose LIMIT 1',
            ['user_id' => $userId, 'purpose' => 'verify_email']
        )->fetch();

        if (!$existsOtp) {
            $pdo->prepare(
                'INSERT INTO otp_tokens (user_id, identifier, purpose, otp_hash, attempts, max_attempts, expires_at, used_at, ip_address)
                 VALUES (:user_id, :identifier, :purpose, :otp_hash, 1, 5, DATE_ADD(NOW(), INTERVAL 10 MINUTE), NOW(), :ip)'
            )->execute([
                'user_id' => $userId,
                'identifier' => 'user.dummy@example.test',
                'purpose' => 'verify_email',
                'otp_hash' => password_hash('000000', PASSWORD_DEFAULT),
                'ip' => '127.0.0.1',
            ]);
        }
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function seedTemplates(PDO $pdo): array
    {
        $catSlug = 'minimalis-modern-dummy';
        $categoryId = $this->findIdByColumn($pdo, 'template_categories', 'slug', $catSlug);
        if ($categoryId === null) {
            $pdo->prepare(
                'INSERT INTO template_categories (name_id, name_en, slug, description_id, description_en, sort_order, is_active)
                 VALUES (:name_id, :name_en, :slug, :desc_id, :desc_en, 1, 1)'
            )->execute([
                'name_id' => 'Minimalis Modern (Dummy)',
                'name_en' => 'Modern Minimalist (Dummy)',
                'slug' => $catSlug,
                'desc_id' => 'Kategori tema uji coba bergaya minimalis modern.',
                'desc_en' => 'Dummy modern minimalist theme category.',
            ]);
            $categoryId = (int) $pdo->lastInsertId();
        }

        $tplSlug = 'ivory-elegance-dummy';
        $templateId = $this->findIdByColumn($pdo, 'templates', 'slug', $tplSlug);
        if ($templateId === null) {
            $pdo->prepare(
                'INSERT INTO templates (category_id, code, name_id, name_en, slug, base_price, description_id, description_en, view_path, config_schema_json, is_featured, status)
                 VALUES (:category_id, :code, :name_id, :name_en, :slug, 0.00, :desc_id, :desc_en, :view_path, :schema, 0, :status)'
            )->execute([
                'category_id' => $categoryId,
                'code' => 'TPL-DUMMY-01',
                'name_id' => 'Ivory Elegance (Dummy)',
                'name_en' => 'Ivory Elegance (Dummy)',
                'slug' => $tplSlug,
                'desc_id' => 'Template undangan website bergaya ivory minimalis untuk pengujian.',
                'desc_en' => 'Minimalist ivory website invitation template for testing.',
                'view_path' => 'invitations/themes/dummy-ivory',
                'schema' => json_encode(['palette' => 'ivory', 'dummy' => true], JSON_UNESCAPED_UNICODE),
                'status' => 'active',
            ]);
            $templateId = (int) $pdo->lastInsertId();
        }

        // Kategori & template dummy kedua untuk pengujian filter kategori & pengurutan harga
        $catSlug2 = 'adat-nusantara-dummy';
        $categoryId2 = $this->findIdByColumn($pdo, 'template_categories', 'slug', $catSlug2);
        if ($categoryId2 === null) {
            $pdo->prepare(
                'INSERT INTO template_categories (name_id, name_en, slug, description_id, description_en, sort_order, is_active)
                 VALUES (:name_id, :name_en, :slug, :desc_id, :desc_en, 2, 1)'
            )->execute([
                'name_id' => 'Adat Nusantara (Dummy)',
                'name_en' => 'Traditional Heritage (Dummy)',
                'slug' => $catSlug2,
                'desc_id' => 'Kategori tema adat uji coba.',
                'desc_en' => 'Dummy traditional heritage category.',
            ]);
            $categoryId2 = (int) $pdo->lastInsertId();
        }

        $tplSlug2 = 'botanical-classic-dummy';
        if ($this->findIdByColumn($pdo, 'templates', 'slug', $tplSlug2) === null) {
            $pdo->prepare(
                'INSERT INTO templates (category_id, code, name_id, name_en, slug, base_price, description_id, description_en, view_path, config_schema_json, is_featured, status)
                 VALUES (:category_id, :code, :name_id, :name_en, :slug, 50000.00, :desc_id, :desc_en, :view_path, :schema, 0, :status)'
            )->execute([
                'category_id' => $categoryId2,
                'code' => 'TPL-DUMMY-02',
                'name_id' => 'Botanical Classic (Dummy)',
                'name_en' => 'Botanical Classic (Dummy)',
                'slug' => $tplSlug2,
                'desc_id' => 'Template undangan website klasik botani untuk pengujian pengurutan harga.',
                'desc_en' => 'Classic botanical website invitation template for price sorting tests.',
                'view_path' => 'invitations/themes/dummy-botanical',
                'schema' => json_encode(['palette' => 'sage', 'dummy' => true], JSON_UNESCAPED_UNICODE),
                'status' => 'active',
            ]);
        }

        $tagSlug = 'elegan-dummy';
        $tagId = $this->findIdByColumn($pdo, 'template_tags', 'slug', $tagSlug);
        if ($tagId === null) {
            $pdo->prepare(
                'INSERT INTO template_tags (name_id, name_en, slug) VALUES (:name_id, :name_en, :slug)'
            )->execute([
                'name_id' => 'Elegan (Dummy)',
                'name_en' => 'Elegant (Dummy)',
                'slug' => $tagSlug,
            ]);
            $tagId = (int) $pdo->lastInsertId();
        }

        $pdo->prepare(
            'INSERT IGNORE INTO template_tag_map (template_id, tag_id) VALUES (:template_id, :tag_id)'
        )->execute(['template_id' => $templateId, 'tag_id' => $tagId]);

        return [$categoryId, $templateId];
    }

    private function seedPackages(PDO $pdo): int
    {
        $slug = 'paket-uji-coba-dummy';
        $packageId = $this->findIdByColumn($pdo, 'packages', 'slug', $slug);
        if ($packageId === null) {
            $pdo->prepare(
                'INSERT INTO packages (code, name_id, name_en, slug, description_id, description_en, price, discount_price, currency, duration_days, max_invitations, max_photos, sort_order, is_recommended, status)
                 VALUES (:code, :name_id, :name_en, :slug, :desc_id, :desc_en, 0.00, NULL, :currency, NULL, 1, 10, 1, 1, :status)'
            )->execute([
                'code' => 'PKG-DUMMY-01',
                'name_id' => 'Paket Uji Coba (Dummy)',
                'name_en' => 'Trial Package (Dummy)',
                'slug' => $slug,
                'desc_id' => 'Paket dummy tanpa asumsi harga dan durasi produksi.',
                'desc_en' => 'Dummy package without assumed production pricing or duration.',
                'currency' => 'IDR',
                'status' => 'active',
            ]);
            $packageId = (int) $pdo->lastInsertId();
        }

        $features = [
            ['key' => 'rsvp_module', 'id' => 'Konfirmasi Kehadiran (RSVP)', 'en' => 'RSVP Confirmation', 'val' => 'Aktif'],
            ['key' => 'guestbook_module', 'id' => 'Buku Tamu & Ucapan', 'en' => 'Guestbook & Wishes', 'val' => 'Aktif'],
        ];

        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO package_features (package_id, feature_key, label_id, label_en, feature_value, is_included, sort_order)
             VALUES (:package_id, :feature_key, :label_id, :label_en, :feature_value, 1, :sort_order)'
        );
        foreach ($features as $idx => $feat) {
            $stmt->execute([
                'package_id' => $packageId,
                'feature_key' => $feat['key'],
                'label_id' => $feat['id'],
                'label_en' => $feat['en'],
                'feature_value' => $feat['val'],
                'sort_order' => $idx + 1,
            ]);
        }

        return $packageId;
    }

    private function seedMusic(PDO $pdo): int
    {
        $title = 'Instrumental Romantis (Dummy)';
        $existing = $this->findIdByColumn($pdo, 'music_catalog', 'title', $title);
        if ($existing !== null) {
            return $existing;
        }

        $pdo->prepare(
            'INSERT INTO music_catalog (title, artist, genre, audio_url, duration_seconds, is_active)
             VALUES (:title, :artist, :genre, :audio_url, 180, 1)'
        )->execute([
            'title' => $title,
            'artist' => 'Artis Uji (Dummy)',
            'genre' => 'Acoustic',
            'audio_url' => '/assets/audio/dummy-sample.mp3',
        ]);

        return (int) $pdo->lastInsertId();
    }

    private function seedVoucher(PDO $pdo): int
    {
        $code = 'DUMMYVOUCHER';
        $existing = $this->findIdByColumn($pdo, 'vouchers', 'code', $code);
        if ($existing !== null) {
            return $existing;
        }

        $pdo->prepare(
            'INSERT INTO vouchers (code, name, discount_type, discount_value, min_order_amount, usage_limit, used_count, starts_at, ends_at, is_active)
             VALUES (:code, :name, :type, 0.00, 0.00, 100, 0, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY), 1)'
        )->execute([
            'code' => $code,
            'name' => 'Voucher Pengujian (Dummy)',
            'type' => 'fixed',
        ]);

        return (int) $pdo->lastInsertId();
    }

    private function seedOrderAndPayment(PDO $pdo, int $userId, int $adminId, int $packageId, int $templateId, int $voucherId): int
    {
        $orderNumber = 'ORD-DUMMY-0001';
        $orderId = $this->findIdByColumn($pdo, 'orders', 'order_number', $orderNumber);
        if ($orderId === null) {
            $pdo->prepare(
                'INSERT INTO orders (order_number, user_id, package_id, template_id, voucher_id, voucher_code_snapshot, subtotal_amount, discount_amount, total_amount, currency, status, notes, paid_at, verified_by_admin_id)
                 VALUES (:order_number, :user_id, :package_id, :template_id, :voucher_id, :voucher_code, 0.00, 0.00, 0.00, :currency, :status, :notes, NOW(), :admin_id)'
            )->execute([
                'order_number' => $orderNumber,
                'user_id' => $userId,
                'package_id' => $packageId,
                'template_id' => $templateId,
                'voucher_id' => $voucherId,
                'voucher_code' => 'DUMMYVOUCHER',
                'currency' => 'IDR',
                'status' => 'paid',
                'notes' => 'Pesanan dummy untuk pengujian relasi database.',
                'admin_id' => $adminId,
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                'INSERT INTO order_items (order_id, item_type, package_id, template_id, item_name_snapshot, template_name_snapshot, unit_price_snapshot, quantity, total_price_snapshot, duration_days_snapshot, features_snapshot_json)
                 VALUES (:order_id, :item_type, :package_id, :template_id, :item_name, :tpl_name, 0.00, 1, 0.00, NULL, :features)'
            )->execute([
                'order_id' => $orderId,
                'item_type' => 'package',
                'package_id' => $packageId,
                'template_id' => $templateId,
                'item_name' => 'Paket Uji Coba (Dummy)',
                'tpl_name' => 'Ivory Elegance (Dummy)',
                'features' => json_encode([
                    'rsvp_module' => 'Aktif',
                    'guestbook_module' => 'Aktif',
                    'snapshot_note' => 'Data dummy uji snapshot',
                ], JSON_UNESCAPED_UNICODE),
            ]);
        }

        $txCode = 'TRX-DUMMY-0001';
        $txId = $this->findIdByColumn($pdo, 'payment_transactions', 'transaction_code', $txCode);
        if ($txId === null) {
            $pdo->prepare(
                'INSERT INTO payment_transactions (order_id, user_id, transaction_code, payment_method, payment_channel, amount, currency, status, paid_at, verified_at, verified_by_admin_id, admin_note)
                 VALUES (:order_id, :user_id, :tx_code, :method, :channel, 0.00, :currency, :status, NOW(), NOW(), :admin_id, :note)'
            )->execute([
                'order_id' => $orderId,
                'user_id' => $userId,
                'tx_code' => $txCode,
                'method' => 'bank_transfer',
                'channel' => 'BANK-DUMMY',
                'currency' => 'IDR',
                'status' => 'verified',
                'admin_id' => $adminId,
                'note' => 'Verifikasi dummy untuk pengujian.',
            ]);
            $txId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                'INSERT INTO payment_proofs (payment_transaction_id, order_id, uploaded_by_user_id, storage_driver, object_path, original_filename, mime_type, file_size_bytes, verification_status, reviewed_by_admin_id, reviewed_at)
                 VALUES (:tx_id, :order_id, :user_id, :driver, :object_path, :orig_name, :mime, 1024, :status, :admin_id, NOW())'
            )->execute([
                'tx_id' => $txId,
                'order_id' => $orderId,
                'user_id' => $userId,
                'driver' => 'local',
                'object_path' => 'dummy/payment-proof-sample.jpg',
                'orig_name' => 'dummy-proof.jpg',
                'mime' => 'image/jpeg',
                'status' => 'approved',
                'admin_id' => $adminId,
            ]);
        }

        return $orderId;
    }

    private function seedInvitationAndGuestModules(PDO $pdo, int $orderId, int $userId, int $templateId, int $musicId, int $adminId): int
    {
        $slug = 'contoh-undangan-dummy';
        $invId = $this->findIdByColumn($pdo, 'invitations', 'slug', $slug);
        if ($invId === null) {
            $pdo->prepare(
                'INSERT INTO invitations (order_id, user_id, template_id, music_id, slug, title, groom_name, groom_father, groom_mother, bride_name, bride_father, bride_mother, opening_quote, default_lang, status, published_at)
                 VALUES (:order_id, :user_id, :template_id, :music_id, :slug, :title, :groom, :gf, :gm, :bride, :bf, :bm, :quote, :lang, :status, NOW())'
            )->execute([
                'order_id' => $orderId,
                'user_id' => $userId,
                'template_id' => $templateId,
                'music_id' => $musicId,
                'slug' => $slug,
                'title' => 'Pernikahan Contoh A & B (Dummy)',
                'groom' => 'Mempelai Pria (Dummy)',
                'gf' => 'Ayah Pria (Dummy)',
                'gm' => 'Ibu Pria (Dummy)',
                'bride' => 'Mempelai Wanita (Dummy)',
                'bf' => 'Ayah Wanita (Dummy)',
                'bm' => 'Ibu Wanita (Dummy)',
                'quote' => 'Kutipan pembuka undangan dummy untuk pengujian sistem.',
                'lang' => 'id',
                'status' => 'published',
            ]);
            $invId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                'INSERT INTO invitation_events (invitation_id, event_type, event_title, event_date, start_time, end_time, timezone_label, venue_name, venue_address, sort_order)
                 VALUES (:inv_id, :type, :title, DATE_ADD(CURDATE(), INTERVAL 30 DAY), :start, :end, :tz, :venue, :addr, 1)'
            )->execute([
                'inv_id' => $invId,
                'type' => 'resepsi',
                'title' => 'Resepsi Pernikahan (Dummy)',
                'start' => '10:00:00',
                'end' => '13:00:00',
                'tz' => 'WIB',
                'venue' => 'Gedung Uji Coba (Dummy)',
                'addr' => 'Jl. Contoh Pengujian No. 1, Kota Uji',
            ]);

            $pdo->prepare(
                'INSERT INTO invitation_photos (invitation_id, photo_type, file_path, caption, sort_order)
                 VALUES (:inv_id, :type, :path, :caption, 1)'
            )->execute([
                'inv_id' => $invId,
                'type' => 'cover',
                'path' => '/assets/images/dummy-cover.jpg',
                'caption' => 'Foto sampul dummy',
            ]);

            $pdo->prepare(
                'INSERT INTO rsvps (invitation_id, guest_name, guest_phone, attendance_status, guest_count, message)
                 VALUES (:inv_id, :name, :phone, :status, 2, :msg)'
            )->execute([
                'inv_id' => $invId,
                'name' => 'Tamu Uji (Dummy)',
                'phone' => '080000000002',
                'status' => 'attending',
                'msg' => 'InsyaAllah hadir (data dummy).',
            ]);

            $pdo->prepare(
                'INSERT INTO guestbook_entries (invitation_id, sender_name, sender_relation, message, is_approved)
                 VALUES (:inv_id, :name, :rel, :msg, 1)'
            )->execute([
                'inv_id' => $invId,
                'name' => 'Sahabat Uji (Dummy)',
                'rel' => 'Rekan Kerja',
                'msg' => 'Selamat menempuh hidup baru (data dummy).',
            ]);

            $pdo->prepare(
                'INSERT INTO digital_envelopes (invitation_id, channel_type, provider_name, account_number, account_holder_name, is_active, sort_order)
                 VALUES (:inv_id, :type, :provider, :acc, :holder, 1, 1)'
            )->execute([
                'inv_id' => $invId,
                'type' => 'bank',
                'provider' => 'Bank Uji (Dummy)',
                'acc' => '0000000000',
                'holder' => 'Nama Pemilik Rekening (Dummy)',
            ]);
        }

        $existsReview = Database::query(
            'SELECT id FROM reviews WHERE user_id = :user_id AND order_id = :order_id LIMIT 1',
            ['user_id' => $userId, 'order_id' => $orderId]
        )->fetch();
        if (!$existsReview) {
            $pdo->prepare(
                'INSERT INTO reviews (user_id, template_id, order_id, rating, comment, is_published, moderated_by_admin_id)
                 VALUES (:user_id, :template_id, :order_id, 5, :comment, 1, :admin_id)'
            )->execute([
                'user_id' => $userId,
                'template_id' => $templateId,
                'order_id' => $orderId,
                'comment' => 'Ulasan dummy untuk pengujian fitur testimoni.',
                'admin_id' => $adminId,
            ]);
        }

        $pdo->prepare(
            'INSERT IGNORE INTO favorites (user_id, template_id) VALUES (:user_id, :template_id)'
        )->execute(['user_id' => $userId, 'template_id' => $templateId]);

        return $invId;
    }

    private function seedContentSupportAndAudit(PDO $pdo, int $userId, int $adminId, int $invitationId, int $orderId): void
    {
        $existsNotif = Database::query(
            'SELECT id FROM notifications WHERE user_id = :user_id LIMIT 1',
            ['user_id' => $userId]
        )->fetch();
        if (!$existsNotif) {
            $pdo->prepare(
                'INSERT INTO notifications (user_id, channel, type, title, message, is_read)
                 VALUES (:user_id, :channel, :type, :title, :msg, 0)'
            )->execute([
                'user_id' => $userId,
                'channel' => 'in_app',
                'type' => 'order_verified',
                'title' => 'Pesanan Terverifikasi (Dummy)',
                'msg' => 'Notifikasi dummy untuk pengujian sistem.',
            ]);
        }

        $pdo->prepare(
            'INSERT IGNORE INTO website_contents (section_key, content_key, value_id, value_en, content_type, is_active, updated_by_admin_id)
             VALUES (:section, :key, :val_id, :val_en, :type, 1, :admin_id)'
        )->execute([
            'section' => 'home_hero',
            'key' => 'headline',
            'val_id' => 'Undangan Pernikahan Digital Modern (Dummy)',
            'val_en' => 'Modern Digital Wedding Invitation (Dummy)',
            'type' => 'text',
            'admin_id' => $adminId,
        ]);

        $blogCatSlug = 'tips-pernikahan-dummy';
        $blogCatId = $this->findIdByColumn($pdo, 'blog_categories', 'slug', $blogCatSlug);
        if ($blogCatId === null) {
            $pdo->prepare(
                'INSERT INTO blog_categories (name_id, name_en, slug, is_active) VALUES (:id, :en, :slug, 1)'
            )->execute([
                'id' => 'Tips Pernikahan (Dummy)',
                'en' => 'Wedding Tips (Dummy)',
                'slug' => $blogCatSlug,
            ]);
            $blogCatId = (int) $pdo->lastInsertId();
        }

        $articleSlug = 'panduan-undangan-digital-dummy';
        if ($this->findIdByColumn($pdo, 'blog_articles', 'slug', $articleSlug) === null) {
            $pdo->prepare(
                'INSERT INTO blog_articles (category_id, author_admin_id, slug, title_id, title_en, excerpt_id, excerpt_en, content_id, content_en, status, published_at)
                 VALUES (:cat_id, :admin_id, :slug, :t_id, :t_en, :ex_id, :ex_en, :c_id, :c_en, :status, NOW())'
            )->execute([
                'cat_id' => $blogCatId,
                'admin_id' => $adminId,
                'slug' => $articleSlug,
                't_id' => 'Panduan Undangan Digital (Dummy)',
                't_en' => 'Digital Invitation Guide (Dummy)',
                'ex_id' => 'Ringkasan artikel dummy untuk pengujian.',
                'ex_en' => 'Dummy article excerpt for testing.',
                'c_id' => 'Konten artikel blog dummy berbahasa Indonesia.',
                'c_en' => 'Dummy blog article content in English.',
                'status' => 'published',
            ]);
        }

        $existsContact = Database::query('SELECT id FROM contact_information LIMIT 1')->fetch();
        if (!$existsContact) {
            $pdo->prepare(
                'INSERT INTO contact_information (contact_type, label_id, label_en, value, sort_order, is_active)
                 VALUES (:type, :l_id, :l_en, :val, 1, 1)'
            )->execute([
                'type' => 'email',
                'l_id' => 'Email Dukungan (Dummy)',
                'l_en' => 'Support Email (Dummy)',
                'val' => 'support.dummy@example.test',
            ]);
        }

        $convCode = 'CHAT-DUMMY-0001';
        $convId = $this->findIdByColumn($pdo, 'live_chat_conversations', 'conversation_code', $convCode);
        if ($convId === null) {
            $pdo->prepare(
                'INSERT INTO live_chat_conversations (conversation_code, user_id, assigned_admin_id, subject, status, last_message_at)
                 VALUES (:code, :user_id, :admin_id, :subject, :status, NOW())'
            )->execute([
                'code' => $convCode,
                'user_id' => $userId,
                'admin_id' => $adminId,
                'subject' => 'Pertanyaan Uji Coba (Dummy)',
                'status' => 'open',
            ]);
            $convId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                'INSERT INTO live_chat_messages (conversation_id, sender_type, sender_user_id, message, is_read)
                 VALUES (:conv_id, :sender, :user_id, :msg, 0)'
            )->execute([
                'conv_id' => $convId,
                'sender' => 'user',
                'user_id' => $userId,
                'msg' => 'Halo, ini pesan live chat dummy untuk pengujian.',
            ]);
        }

        $schedules = [
            [1, 'Senin', 'Monday', 1, '09:00:00', '17:00:00'],
            [2, 'Selasa', 'Tuesday', 1, '09:00:00', '17:00:00'],
            [3, 'Rabu', 'Wednesday', 1, '09:00:00', '17:00:00'],
            [4, 'Kamis', 'Thursday', 1, '09:00:00', '17:00:00'],
            [5, 'Jumat', 'Friday', 1, '09:00:00', '17:00:00'],
            [6, 'Sabtu', 'Saturday', 1, '09:00:00', '14:00:00'],
            [7, 'Minggu', 'Sunday', 0, null, null],
        ];
        $schedStmt = $pdo->prepare(
            'INSERT IGNORE INTO customer_service_schedules (day_of_week, day_name_id, day_name_en, is_open, open_time, close_time, timezone, notes)
             VALUES (:day, :id, :en, :open, :ot, :ct, :tz, :notes)'
        );
        foreach ($schedules as $s) {
            $schedStmt->execute([
                'day' => $s[0],
                'id' => $s[1],
                'en' => $s[2],
                'open' => $s[3],
                'ot' => $s[4],
                'ct' => $s[5],
                'tz' => 'Asia/Jakarta',
                'notes' => 'Jadwal uji dummy',
            ]);
        }

        $pdo->prepare(
            'INSERT IGNORE INTO holidays (holiday_date, name_id, name_en, is_cs_closed, notes)
             VALUES (:date, :id, :en, 1, :notes)'
        )->execute([
            'date' => '2026-12-25',
            'id' => 'Hari Libur Uji (Dummy)',
            'en' => 'Dummy Holiday',
            'notes' => 'Data dummy pengujian jadwal libur CS.',
        ]);

        $existsAudit = Database::query('SELECT id FROM audit_logs WHERE action = :action LIMIT 1', ['action' => 'seed_dummy'])->fetch();
        if (!$existsAudit) {
            $pdo->prepare(
                'INSERT INTO audit_logs (actor_type, actor_id, action, entity_type, entity_id, new_values_json, ip_address)
                 VALUES (:actor_type, :actor_id, :action, :entity_type, :entity_id, :new_val, :ip)'
            )->execute([
                'actor_type' => 'system',
                'actor_id' => null,
                'action' => 'seed_dummy',
                'entity_type' => 'invitations',
                'entity_id' => $invitationId,
                'new_val' => json_encode(['order_id' => $orderId, 'invitation_id' => $invitationId], JSON_UNESCAPED_UNICODE),
                'ip' => '127.0.0.1',
            ]);
        }

        $existsChannel = Database::query('SELECT id FROM payment_channels LIMIT 1')->fetch();
        if (!$existsChannel) {
            $pdo->prepare(
                'INSERT INTO payment_channels (channel_type, name, account_number, account_holder_name, instructions, is_active, sort_order)
                 VALUES (:type, :name, :acc, :holder, :inst, 1, 1)'
            )->execute([
                'type' => 'bank_transfer',
                'name' => 'Bank Uji (Dummy)',
                'acc' => '0000000000',
                'holder' => 'Pemilik Rekening Uji (Dummy)',
                'inst' => 'Data rekening dummy untuk pengujian lokal. Ganti melalui menu Kelola QRIS & Pembayaran Admin.',
            ]);
        }
    }

    private function findIdByColumn(PDO $pdo, string $table, string $column, string $value): ?int
    {
        $stmt = $pdo->prepare("SELECT id FROM `{$table}` WHERE `{$column}` = :value LIMIT 1");
        $stmt->execute(['value' => $value]);
        $row = $stmt->fetch();
        return $row !== false ? (int) $row['id'] : null;
    }
}
