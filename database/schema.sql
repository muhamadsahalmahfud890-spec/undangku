-- ============================================================================
-- UndangKu — Skema Database Lengkap (Siap Impor via phpMyAdmin)
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `undangku_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `undangku_db`;

-- Migration 001: Tabel tracking migrasi, pengguna, admin, verifikasi, dan OTP

CREATE TABLE IF NOT EXISTS `schema_migrations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `migration` VARCHAR(191) NOT NULL,
    `executed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_schema_migrations_name` (`migration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `uuid` CHAR(36) NOT NULL,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(191) NOT NULL,
    `phone` VARCHAR(30) NULL,
    `password_hash` VARCHAR(255) NULL,
    `google_id` VARCHAR(191) NULL,
    `auth_provider` ENUM('local', 'google', 'both') NOT NULL DEFAULT 'local',
    `avatar_url` VARCHAR(500) NULL,
    `preferred_lang` ENUM('id', 'en') NOT NULL DEFAULT 'id',
    `email_verified_at` DATETIME NULL,
    `status` ENUM('pending', 'active', 'suspended') NOT NULL DEFAULT 'pending',
    `last_login_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_uuid` (`uuid`),
    UNIQUE KEY `uq_users_email` (`email`),
    UNIQUE KEY `uq_users_google_id` (`google_id`),
    KEY `idx_users_phone` (`phone`),
    KEY `idx_users_status` (`status`),
    KEY `idx_users_deleted_at` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admins` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(191) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('super_admin', 'admin', 'cs_agent') NOT NULL DEFAULT 'admin',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `last_login_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_admins_email` (`email`),
    KEY `idx_admins_role_active` (`role`, `is_active`),
    KEY `idx_admins_deleted_at` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_verifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `verification_type` ENUM('email', 'phone', 'account_recovery') NOT NULL DEFAULT 'email',
    `token_hash` CHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `verified_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_verifications_token` (`token_hash`),
    KEY `idx_user_verifications_user_id` (`user_id`),
    KEY `idx_user_verifications_expires_at` (`expires_at`),
    CONSTRAINT `fk_user_verifications_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `otp_tokens` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NULL,
    `identifier` VARCHAR(191) NOT NULL,
    `purpose` ENUM('register', 'login', 'reset_password', 'verify_email') NOT NULL,
    `otp_hash` VARCHAR(255) NOT NULL,
    `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `max_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 5,
    `expires_at` DATETIME NOT NULL,
    `used_at` DATETIME NULL,
    `ip_address` VARCHAR(45) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_otp_tokens_user_id` (`user_id`),
    KEY `idx_otp_tokens_identifier_purpose` (`identifier`, `purpose`),
    KEY `idx_otp_tokens_expires_at` (`expires_at`),
    CONSTRAINT `fk_otp_tokens_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Migration 002: Kategori tema, tema undangan, tag, paket, fitur paket, musik, dan voucher

CREATE TABLE IF NOT EXISTS `template_categories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name_id` VARCHAR(100) NOT NULL,
    `name_en` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(120) NOT NULL,
    `description_id` TEXT NULL,
    `description_en` TEXT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_template_categories_slug` (`slug`),
    KEY `idx_template_categories_active_sort` (`is_active`, `sort_order`),
    KEY `idx_template_categories_deleted_at` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `templates` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_id` BIGINT UNSIGNED NOT NULL,
    `code` VARCHAR(50) NOT NULL,
    `name_id` VARCHAR(150) NOT NULL,
    `name_en` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(160) NOT NULL,
    `description_id` TEXT NULL,
    `description_en` TEXT NULL,
    `preview_url` VARCHAR(500) NULL,
    `thumbnail_url` VARCHAR(500) NULL,
    `view_path` VARCHAR(191) NOT NULL,
    `config_schema_json` LONGTEXT NULL,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `status` ENUM('draft', 'active', 'archived') NOT NULL DEFAULT 'draft',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_templates_code` (`code`),
    UNIQUE KEY `uq_templates_slug` (`slug`),
    KEY `idx_templates_category_id` (`category_id`),
    KEY `idx_templates_status_featured` (`status`, `is_featured`),
    KEY `idx_templates_deleted_at` (`deleted_at`),
    CONSTRAINT `fk_templates_category`
        FOREIGN KEY (`category_id`) REFERENCES `template_categories` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `template_tags` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name_id` VARCHAR(80) NOT NULL,
    `name_en` VARCHAR(80) NOT NULL,
    `slug` VARCHAR(100) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_template_tags_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `template_tag_map` (
    `template_id` BIGINT UNSIGNED NOT NULL,
    `tag_id` BIGINT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`template_id`, `tag_id`),
    KEY `idx_template_tag_map_tag_id` (`tag_id`),
    CONSTRAINT `fk_template_tag_map_template`
        FOREIGN KEY (`template_id`) REFERENCES `templates` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_template_tag_map_tag`
        FOREIGN KEY (`tag_id`) REFERENCES `template_tags` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `packages` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(50) NOT NULL,
    `name_id` VARCHAR(120) NOT NULL,
    `name_en` VARCHAR(120) NOT NULL,
    `slug` VARCHAR(140) NOT NULL,
    `description_id` TEXT NULL,
    `description_en` TEXT NULL,
    `price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `discount_price` DECIMAL(15,2) NULL,
    `currency` CHAR(3) NOT NULL DEFAULT 'IDR',
    `duration_days` INT UNSIGNED NULL,
    `max_invitations` INT UNSIGNED NOT NULL DEFAULT 1,
    `max_photos` INT UNSIGNED NOT NULL DEFAULT 10,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_recommended` TINYINT(1) NOT NULL DEFAULT 0,
    `status` ENUM('draft', 'active', 'archived') NOT NULL DEFAULT 'draft',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_packages_code` (`code`),
    UNIQUE KEY `uq_packages_slug` (`slug`),
    KEY `idx_packages_status_sort` (`status`, `sort_order`),
    KEY `idx_packages_deleted_at` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `package_features` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `package_id` BIGINT UNSIGNED NOT NULL,
    `feature_key` VARCHAR(100) NOT NULL,
    `label_id` VARCHAR(191) NOT NULL,
    `label_en` VARCHAR(191) NOT NULL,
    `feature_value` VARCHAR(120) NULL,
    `is_included` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_package_features_pkg_key` (`package_id`, `feature_key`),
    KEY `idx_package_features_sort` (`package_id`, `sort_order`),
    CONSTRAINT `fk_package_features_package`
        FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `music_catalog` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(150) NOT NULL,
    `artist` VARCHAR(120) NULL,
    `genre` VARCHAR(80) NULL,
    `audio_url` VARCHAR(500) NOT NULL,
    `duration_seconds` INT UNSIGNED NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_music_catalog_genre_active` (`genre`, `is_active`),
    KEY `idx_music_catalog_deleted_at` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vouchers` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(50) NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `discount_type` ENUM('fixed', 'percentage') NOT NULL,
    `discount_value` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `max_discount_amount` DECIMAL(15,2) NULL,
    `min_order_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `usage_limit` INT UNSIGNED NULL,
    `used_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `starts_at` DATETIME NULL,
    `ends_at` DATETIME NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_vouchers_code` (`code`),
    KEY `idx_vouchers_active_period` (`is_active`, `starts_at`, `ends_at`),
    KEY `idx_vouchers_deleted_at` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Migration 003: Pesanan, snapshot item pesanan, transaksi pembayaran, dan bukti bayar

CREATE TABLE IF NOT EXISTS `orders` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_number` VARCHAR(40) NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `package_id` BIGINT UNSIGNED NULL,
    `template_id` BIGINT UNSIGNED NULL,
    `voucher_id` BIGINT UNSIGNED NULL,
    `voucher_code_snapshot` VARCHAR(50) NULL,
    `subtotal_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `discount_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `total_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `currency` CHAR(3) NOT NULL DEFAULT 'IDR',
    `status` ENUM('pending_payment', 'awaiting_verification', 'paid', 'rejected', 'cancelled', 'expired', 'refunded') NOT NULL DEFAULT 'pending_payment',
    `notes` TEXT NULL,
    `expires_at` DATETIME NULL,
    `paid_at` DATETIME NULL,
    `verified_by_admin_id` BIGINT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_orders_order_number` (`order_number`),
    KEY `idx_orders_user_status` (`user_id`, `status`),
    KEY `idx_orders_expires_at` (`expires_at`),
    KEY `idx_orders_package_id` (`package_id`),
    KEY `idx_orders_template_id` (`template_id`),
    KEY `idx_orders_voucher_id` (`voucher_id`),
    KEY `idx_orders_verified_by` (`verified_by_admin_id`),
    KEY `idx_orders_deleted_at` (`deleted_at`),
    CONSTRAINT `fk_orders_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_orders_package`
        FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_orders_template`
        FOREIGN KEY (`template_id`) REFERENCES `templates` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_orders_voucher`
        FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_orders_verified_by_admin`
        FOREIGN KEY (`verified_by_admin_id`) REFERENCES `admins` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_items` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` BIGINT UNSIGNED NOT NULL,
    `item_type` ENUM('package', 'addon', 'template_upgrade') NOT NULL DEFAULT 'package',
    `package_id` BIGINT UNSIGNED NULL,
    `template_id` BIGINT UNSIGNED NULL,
    `item_name_snapshot` VARCHAR(191) NOT NULL,
    `template_name_snapshot` VARCHAR(191) NULL,
    `unit_price_snapshot` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
    `total_price_snapshot` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `duration_days_snapshot` INT UNSIGNED NULL,
    `features_snapshot_json` LONGTEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_order_items_order_id` (`order_id`),
    KEY `idx_order_items_package_id` (`package_id`),
    KEY `idx_order_items_template_id` (`template_id`),
    CONSTRAINT `fk_order_items_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_order_items_package`
        FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_order_items_template`
        FOREIGN KEY (`template_id`) REFERENCES `templates` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payment_transactions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `transaction_code` VARCHAR(60) NOT NULL,
    `payment_method` ENUM('bank_transfer', 'ewallet', 'qris', 'manual') NOT NULL DEFAULT 'bank_transfer',
    `payment_channel` VARCHAR(80) NULL,
    `amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `currency` CHAR(3) NOT NULL DEFAULT 'IDR',
    `status` ENUM('pending', 'submitted', 'verified', 'rejected', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
    `paid_at` DATETIME NULL,
    `verified_at` DATETIME NULL,
    `verified_by_admin_id` BIGINT UNSIGNED NULL,
    `admin_note` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_payment_transactions_code` (`transaction_code`),
    KEY `idx_payment_transactions_order_status` (`order_id`, `status`),
    KEY `idx_payment_transactions_user_id` (`user_id`),
    KEY `idx_payment_transactions_verified_by` (`verified_by_admin_id`),
    CONSTRAINT `fk_payment_transactions_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_payment_transactions_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_payment_transactions_admin`
        FOREIGN KEY (`verified_by_admin_id`) REFERENCES `admins` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payment_proofs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `payment_transaction_id` BIGINT UNSIGNED NOT NULL,
    `order_id` BIGINT UNSIGNED NOT NULL,
    `uploaded_by_user_id` BIGINT UNSIGNED NOT NULL,
    `storage_driver` ENUM('gcs', 'local') NOT NULL DEFAULT 'gcs',
    `object_path` VARCHAR(500) NOT NULL,
    `public_url` VARCHAR(500) NULL,
    `original_filename` VARCHAR(255) NOT NULL,
    `mime_type` VARCHAR(100) NOT NULL,
    `file_size_bytes` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `verification_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    `rejection_reason` TEXT NULL,
    `reviewed_by_admin_id` BIGINT UNSIGNED NULL,
    `reviewed_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_payment_proofs_tx_id` (`payment_transaction_id`),
    KEY `idx_payment_proofs_order_status` (`order_id`, `verification_status`),
    KEY `idx_payment_proofs_uploaded_by` (`uploaded_by_user_id`),
    KEY `idx_payment_proofs_reviewed_by` (`reviewed_by_admin_id`),
    CONSTRAINT `fk_payment_proofs_transaction`
        FOREIGN KEY (`payment_transaction_id`) REFERENCES `payment_transactions` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_payment_proofs_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_payment_proofs_user`
        FOREIGN KEY (`uploaded_by_user_id`) REFERENCES `users` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_payment_proofs_admin`
        FOREIGN KEY (`reviewed_by_admin_id`) REFERENCES `admins` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Migration 004: Undangan, jadwal acara, galeri foto, RSVP, buku tamu, amplop digital, ulasan, favorit

CREATE TABLE IF NOT EXISTS `invitations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` BIGINT UNSIGNED NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `template_id` BIGINT UNSIGNED NOT NULL,
    `music_id` BIGINT UNSIGNED NULL,
    `slug` VARCHAR(120) NOT NULL,
    `title` VARCHAR(191) NOT NULL,
    `groom_name` VARCHAR(120) NOT NULL,
    `groom_father` VARCHAR(120) NULL,
    `groom_mother` VARCHAR(120) NULL,
    `bride_name` VARCHAR(120) NOT NULL,
    `bride_father` VARCHAR(120) NULL,
    `bride_mother` VARCHAR(120) NULL,
    `opening_quote` TEXT NULL,
    `love_story_json` LONGTEXT NULL,
    `default_lang` ENUM('id', 'en') NOT NULL DEFAULT 'id',
    `cover_image_url` VARCHAR(500) NULL,
    `custom_settings_json` LONGTEXT NULL,
    `status` ENUM('draft', 'published', 'archived', 'expired') NOT NULL DEFAULT 'draft',
    `published_at` DATETIME NULL,
    `expires_at` DATETIME NULL,
    `view_count` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_invitations_slug` (`slug`),
    KEY `idx_invitations_order_id` (`order_id`),
    KEY `idx_invitations_user_status` (`user_id`, `status`),
    KEY `idx_invitations_template_id` (`template_id`),
    KEY `idx_invitations_music_id` (`music_id`),
    KEY `idx_invitations_expires_at` (`expires_at`),
    KEY `idx_invitations_deleted_at` (`deleted_at`),
    CONSTRAINT `fk_invitations_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_invitations_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_invitations_template`
        FOREIGN KEY (`template_id`) REFERENCES `templates` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_invitations_music`
        FOREIGN KEY (`music_id`) REFERENCES `music_catalog` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invitation_events` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `invitation_id` BIGINT UNSIGNED NOT NULL,
    `event_type` ENUM('akad', 'resepsi', 'pemberkatan', 'ngunduh_mantu', 'other') NOT NULL DEFAULT 'other',
    `event_title` VARCHAR(150) NOT NULL,
    `event_date` DATE NOT NULL,
    `start_time` TIME NOT NULL,
    `end_time` TIME NULL,
    `timezone_label` VARCHAR(20) NOT NULL DEFAULT 'WIB',
    `venue_name` VARCHAR(191) NOT NULL,
    `venue_address` TEXT NOT NULL,
    `map_url` VARCHAR(500) NULL,
    `latitude` DECIMAL(10,7) NULL,
    `longitude` DECIMAL(10,7) NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_invitation_events_inv_date` (`invitation_id`, `event_date`),
    CONSTRAINT `fk_invitation_events_invitation`
        FOREIGN KEY (`invitation_id`) REFERENCES `invitations` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invitation_photos` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `invitation_id` BIGINT UNSIGNED NOT NULL,
    `photo_type` ENUM('cover', 'couple', 'gallery', 'story') NOT NULL DEFAULT 'gallery',
    `file_path` VARCHAR(500) NOT NULL,
    `caption` VARCHAR(255) NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_invitation_photos_inv_type` (`invitation_id`, `photo_type`, `sort_order`),
    CONSTRAINT `fk_invitation_photos_invitation`
        FOREIGN KEY (`invitation_id`) REFERENCES `invitations` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rsvps` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `invitation_id` BIGINT UNSIGNED NOT NULL,
    `guest_name` VARCHAR(120) NOT NULL,
    `guest_phone` VARCHAR(30) NULL,
    `guest_email` VARCHAR(191) NULL,
    `attendance_status` ENUM('attending', 'not_attending', 'maybe') NOT NULL,
    `guest_count` INT UNSIGNED NOT NULL DEFAULT 1,
    `message` TEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_rsvps_inv_status` (`invitation_id`, `attendance_status`),
    CONSTRAINT `fk_rsvps_invitation`
        FOREIGN KEY (`invitation_id`) REFERENCES `invitations` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `guestbook_entries` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `invitation_id` BIGINT UNSIGNED NOT NULL,
    `sender_name` VARCHAR(120) NOT NULL,
    `sender_relation` VARCHAR(100) NULL,
    `message` TEXT NOT NULL,
    `is_approved` TINYINT(1) NOT NULL DEFAULT 1,
    `ip_address` VARCHAR(45) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_guestbook_inv_approved` (`invitation_id`, `is_approved`),
    KEY `idx_guestbook_deleted_at` (`deleted_at`),
    CONSTRAINT `fk_guestbook_invitation`
        FOREIGN KEY (`invitation_id`) REFERENCES `invitations` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `digital_envelopes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `invitation_id` BIGINT UNSIGNED NOT NULL,
    `channel_type` ENUM('bank', 'ewallet', 'qris') NOT NULL DEFAULT 'bank',
    `provider_name` VARCHAR(100) NOT NULL,
    `account_number` VARCHAR(100) NULL,
    `account_holder_name` VARCHAR(150) NOT NULL,
    `qris_image_url` VARCHAR(500) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_digital_envelopes_inv_active` (`invitation_id`, `is_active`, `sort_order`),
    CONSTRAINT `fk_digital_envelopes_invitation`
        FOREIGN KEY (`invitation_id`) REFERENCES `invitations` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `reviews` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `template_id` BIGINT UNSIGNED NULL,
    `order_id` BIGINT UNSIGNED NULL,
    `rating` TINYINT UNSIGNED NOT NULL,
    `comment` TEXT NULL,
    `is_published` TINYINT(1) NOT NULL DEFAULT 0,
    `moderated_by_admin_id` BIGINT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_reviews_user_id` (`user_id`),
    KEY `idx_reviews_template_published` (`template_id`, `is_published`),
    KEY `idx_reviews_order_id` (`order_id`),
    KEY `idx_reviews_moderated_by` (`moderated_by_admin_id`),
    KEY `idx_reviews_deleted_at` (`deleted_at`),
    CONSTRAINT `fk_reviews_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_reviews_template`
        FOREIGN KEY (`template_id`) REFERENCES `templates` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_reviews_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_reviews_admin`
        FOREIGN KEY (`moderated_by_admin_id`) REFERENCES `admins` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `favorites` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `template_id` BIGINT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_favorites_user_template` (`user_id`, `template_id`),
    KEY `idx_favorites_template_id` (`template_id`),
    CONSTRAINT `fk_favorites_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_favorites_template`
        FOREIGN KEY (`template_id`) REFERENCES `templates` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Migration 005: Notifikasi, konten website, blog, kontak, live chat, jadwal CS, hari libur, dan audit log

CREATE TABLE IF NOT EXISTS `notifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NULL,
    `admin_id` BIGINT UNSIGNED NULL,
    `channel` ENUM('in_app', 'email') NOT NULL DEFAULT 'in_app',
    `type` VARCHAR(80) NOT NULL,
    `title` VARCHAR(191) NOT NULL,
    `message` TEXT NOT NULL,
    `action_url` VARCHAR(500) NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `read_at` DATETIME NULL,
    `sent_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notifications_user_read` (`user_id`, `is_read`),
    KEY `idx_notifications_admin_read` (`admin_id`, `is_read`),
    KEY `idx_notifications_type` (`type`),
    CONSTRAINT `fk_notifications_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_notifications_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `website_contents` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `section_key` VARCHAR(100) NOT NULL,
    `content_key` VARCHAR(100) NOT NULL,
    `value_id` LONGTEXT NULL,
    `value_en` LONGTEXT NULL,
    `content_type` ENUM('text', 'html', 'json', 'image_url') NOT NULL DEFAULT 'text',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `updated_by_admin_id` BIGINT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_website_contents_section_key` (`section_key`, `content_key`),
    KEY `idx_website_contents_active` (`is_active`),
    KEY `idx_website_contents_updated_by` (`updated_by_admin_id`),
    CONSTRAINT `fk_website_contents_admin`
        FOREIGN KEY (`updated_by_admin_id`) REFERENCES `admins` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `blog_categories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name_id` VARCHAR(120) NOT NULL,
    `name_en` VARCHAR(120) NOT NULL,
    `slug` VARCHAR(140) NOT NULL,
    `description_id` TEXT NULL,
    `description_en` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_blog_categories_slug` (`slug`),
    KEY `idx_blog_categories_active` (`is_active`),
    KEY `idx_blog_categories_deleted_at` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `blog_articles` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_id` BIGINT UNSIGNED NOT NULL,
    `author_admin_id` BIGINT UNSIGNED NULL,
    `slug` VARCHAR(180) NOT NULL,
    `title_id` VARCHAR(200) NOT NULL,
    `title_en` VARCHAR(200) NULL,
    `excerpt_id` TEXT NULL,
    `excerpt_en` TEXT NULL,
    `content_id` LONGTEXT NOT NULL,
    `content_en` LONGTEXT NULL,
    `thumbnail_url` VARCHAR(500) NULL,
    `status` ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'draft',
    `published_at` DATETIME NULL,
    `view_count` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_blog_articles_slug` (`slug`),
    KEY `idx_blog_articles_category_status` (`category_id`, `status`),
    KEY `idx_blog_articles_author` (`author_admin_id`),
    KEY `idx_blog_articles_published_at` (`published_at`),
    KEY `idx_blog_articles_deleted_at` (`deleted_at`),
    CONSTRAINT `fk_blog_articles_category`
        FOREIGN KEY (`category_id`) REFERENCES `blog_categories` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_blog_articles_author`
        FOREIGN KEY (`author_admin_id`) REFERENCES `admins` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `contact_information` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `contact_type` ENUM('email', 'whatsapp', 'phone', 'address', 'social') NOT NULL,
    `label_id` VARCHAR(120) NOT NULL,
    `label_en` VARCHAR(120) NOT NULL,
    `value` VARCHAR(500) NOT NULL,
    `link_url` VARCHAR(500) NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_contact_information_type_active` (`contact_type`, `is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `live_chat_conversations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `conversation_code` VARCHAR(40) NOT NULL,
    `user_id` BIGINT UNSIGNED NULL,
    `guest_name` VARCHAR(120) NULL,
    `guest_email` VARCHAR(191) NULL,
    `assigned_admin_id` BIGINT UNSIGNED NULL,
    `subject` VARCHAR(191) NULL,
    `status` ENUM('open', 'waiting_admin', 'waiting_user', 'closed') NOT NULL DEFAULT 'open',
    `last_message_at` DATETIME NULL,
    `closed_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_live_chat_conv_code` (`conversation_code`),
    KEY `idx_live_chat_conv_user` (`user_id`),
    KEY `idx_live_chat_conv_admin` (`assigned_admin_id`),
    KEY `idx_live_chat_conv_status_last` (`status`, `last_message_at`),
    CONSTRAINT `fk_live_chat_conv_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_live_chat_conv_admin`
        FOREIGN KEY (`assigned_admin_id`) REFERENCES `admins` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `live_chat_messages` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `conversation_id` BIGINT UNSIGNED NOT NULL,
    `sender_type` ENUM('user', 'guest', 'admin', 'system') NOT NULL,
    `sender_user_id` BIGINT UNSIGNED NULL,
    `sender_admin_id` BIGINT UNSIGNED NULL,
    `message` TEXT NOT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `read_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_live_chat_msg_conv_read` (`conversation_id`, `is_read`),
    KEY `idx_live_chat_msg_user` (`sender_user_id`),
    KEY `idx_live_chat_msg_admin` (`sender_admin_id`),
    CONSTRAINT `fk_live_chat_msg_conversation`
        FOREIGN KEY (`conversation_id`) REFERENCES `live_chat_conversations` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_live_chat_msg_user`
        FOREIGN KEY (`sender_user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_live_chat_msg_admin`
        FOREIGN KEY (`sender_admin_id`) REFERENCES `admins` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_service_schedules` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `day_of_week` TINYINT UNSIGNED NOT NULL,
    `day_name_id` VARCHAR(30) NOT NULL,
    `day_name_en` VARCHAR(30) NOT NULL,
    `is_open` TINYINT(1) NOT NULL DEFAULT 1,
    `open_time` TIME NULL,
    `close_time` TIME NULL,
    `timezone` VARCHAR(60) NOT NULL DEFAULT 'Asia/Jakarta',
    `notes` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_cs_schedules_day` (`day_of_week`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `holidays` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `holiday_date` DATE NOT NULL,
    `name_id` VARCHAR(150) NOT NULL,
    `name_en` VARCHAR(150) NOT NULL,
    `is_cs_closed` TINYINT(1) NOT NULL DEFAULT 1,
    `notes` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_holidays_date` (`holiday_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `actor_type` ENUM('user', 'admin', 'system') NOT NULL,
    `actor_id` BIGINT UNSIGNED NULL,
    `action` VARCHAR(100) NOT NULL,
    `entity_type` VARCHAR(80) NOT NULL,
    `entity_id` BIGINT UNSIGNED NULL,
    `old_values_json` LONGTEXT NULL,
    `new_values_json` LONGTEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(500) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_audit_logs_actor` (`actor_type`, `actor_id`),
    KEY `idx_audit_logs_entity` (`entity_type`, `entity_id`),
    KEY `idx_audit_logs_action` (`action`),
    KEY `idx_audit_logs_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Migration 006: Penyelarasan role tunggal admin, dukungan OTP admin & 2FA user, dan progressive rate limiting

UPDATE `admins` SET `role` = 'admin' WHERE `role` <> 'admin';

ALTER TABLE `admins`
    MODIFY COLUMN `role` ENUM('admin') NOT NULL DEFAULT 'admin';

ALTER TABLE `users`
    ADD COLUMN `two_factor_enabled` TINYINT(1) NOT NULL DEFAULT 1 AFTER `preferred_lang`;

ALTER TABLE `otp_tokens`
    ADD COLUMN `actor_type` ENUM('user', 'admin') NOT NULL DEFAULT 'user' AFTER `id`,
    ADD COLUMN `admin_id` BIGINT UNSIGNED NULL AFTER `user_id`,
    ADD COLUMN `resend_count` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `max_attempts`,
    ADD COLUMN `last_sent_at` DATETIME NULL AFTER `resend_count`,
    ADD KEY `idx_otp_tokens_actor_identifier` (`actor_type`, `identifier`, `purpose`),
    ADD KEY `idx_otp_tokens_admin_id` (`admin_id`),
    ADD CONSTRAINT `fk_otp_tokens_admin`
        FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE;

CREATE TABLE IF NOT EXISTS `auth_rate_limits` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `action_key` VARCHAR(60) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `identifier` VARCHAR(191) NOT NULL DEFAULT '',
    `attempts` INT UNSIGNED NOT NULL DEFAULT 0,
    `first_attempt_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `locked_until` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_auth_rate_limit` (`action_key`, `ip_address`, `identifier`),
    KEY `idx_auth_rate_limit_locked` (`locked_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Migration 007: Penambahan harga dasar template dan tabel gambar preview template

ALTER TABLE `templates`
    ADD COLUMN `base_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `slug`,
    ADD KEY `idx_templates_base_price` (`base_price`);

CREATE TABLE IF NOT EXISTS `template_previews` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `template_id` BIGINT UNSIGNED NOT NULL,
    `image_path` VARCHAR(500) NOT NULL,
    `caption` VARCHAR(191) NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_template_previews_tpl_sort` (`template_id`, `sort_order`),
    CONSTRAINT `fk_template_previews_template`
        FOREIGN KEY (`template_id`) REFERENCES `templates` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Migration 008: Dukungan paket pada draft undangan, kontak, terjemahan server-side, dan ukuran file foto

ALTER TABLE `invitations`
    ADD COLUMN `package_id` BIGINT UNSIGNED NULL AFTER `order_id`,
    ADD COLUMN `contact_info_json` LONGTEXT NULL AFTER `love_story_json`,
    ADD COLUMN `translations_json` LONGTEXT NULL AFTER `contact_info_json`,
    ADD KEY `idx_invitations_package_id` (`package_id`),
    ADD CONSTRAINT `fk_invitations_package`
        FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `invitation_photos`
    ADD COLUMN `file_size_bytes` BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER `file_path`;

-- Migration 009: Saluran pembayaran manual (Transfer Bank & QRIS) yang dikelola admin

CREATE TABLE IF NOT EXISTS `payment_channels` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `channel_type` ENUM('bank_transfer', 'qris') NOT NULL DEFAULT 'bank_transfer',
    `name` VARCHAR(120) NOT NULL,
    `account_number` VARCHAR(100) NULL,
    `account_holder_name` VARCHAR(150) NULL,
    `qris_image_path` VARCHAR(500) NULL,
    `instructions` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_payment_channels_type_active` (`channel_type`, `is_active`, `sort_order`),
    KEY `idx_payment_channels_deleted_at` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Migration 010: Batas RSVP, token verifikasi update RSVP, perpanjangan masa aktif, dan retensi soft delete 30 hari

ALTER TABLE `invitations`
    ADD COLUMN `rsvp_deadline` DATETIME NULL AFTER `expires_at`,
    ADD COLUMN `rsvp_max_guests` INT UNSIGNED NULL AFTER `rsvp_deadline`,
    ADD COLUMN `purge_after` DATETIME NULL AFTER `deleted_at`,
    ADD KEY `idx_invitations_purge_after` (`purge_after`);

ALTER TABLE `rsvps`
    ADD COLUMN `verification_token_hash` CHAR(64) NULL AFTER `ip_address`,
    ADD KEY `idx_rsvps_token_hash` (`verification_token_hash`);

ALTER TABLE `orders`
    ADD COLUMN `order_type` ENUM('initial', 'renewal') NOT NULL DEFAULT 'initial' AFTER `order_number`,
    ADD COLUMN `renewal_invitation_id` BIGINT UNSIGNED NULL AFTER `template_id`,
    ADD KEY `idx_orders_renewal_inv_id` (`renewal_invitation_id`),
    ADD CONSTRAINT `fk_orders_renewal_invitation`
        FOREIGN KEY (`renewal_invitation_id`) REFERENCES `invitations` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE;

-- Migration 011: SEO artikel blog, banner pengumuman terjadwal, dan langkah cara pemesanan

ALTER TABLE `blog_articles`
    ADD COLUMN `seo_title_id` VARCHAR(200) NULL AFTER `slug`,
    ADD COLUMN `seo_title_en` VARCHAR(200) NULL AFTER `seo_title_id`,
    ADD COLUMN `meta_description_id` VARCHAR(320) NULL AFTER `excerpt_en`,
    ADD COLUMN `meta_description_en` VARCHAR(320) NULL AFTER `meta_description_id`;

CREATE TABLE IF NOT EXISTS `announcement_banners` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title_id` VARCHAR(191) NOT NULL,
    `title_en` VARCHAR(191) NOT NULL,
    `content_id` TEXT NOT NULL,
    `content_en` TEXT NOT NULL,
    `starts_at` DATETIME NOT NULL,
    `ends_at` DATETIME NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_by_admin_id` BIGINT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_announcement_banners_active_period` (`is_active`, `starts_at`, `ends_at`),
    KEY `idx_announcement_banners_admin` (`created_by_admin_id`),
    CONSTRAINT `fk_announcement_banners_admin`
        FOREIGN KEY (`created_by_admin_id`) REFERENCES `admins` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `how_to_order_steps` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `step_number` INT UNSIGNED NOT NULL DEFAULT 1,
    `title_id` VARCHAR(191) NOT NULL,
    `title_en` VARCHAR(191) NOT NULL,
    `description_id` TEXT NOT NULL,
    `description_en` TEXT NOT NULL,
    `image_path` VARCHAR(500) NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_how_to_order_steps_sort` (`is_active`, `sort_order`, `step_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tahap 9: Live Chat token/reopen, pelacakan pengingat masa aktif, log pengiriman email, dan jadwal CS default
ALTER TABLE `live_chat_conversations`
    ADD COLUMN `guest_token_hash` CHAR(64) NULL AFTER `guest_email`,
    ADD COLUMN `reopened_at` DATETIME NULL AFTER `closed_at`;

ALTER TABLE `invitations`
    ADD COLUMN `reminder_7d_sent_at` DATETIME NULL AFTER `expires_at`,
    ADD COLUMN `reminder_3d_sent_at` DATETIME NULL AFTER `reminder_7d_sent_at`;

CREATE TABLE IF NOT EXISTS `email_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `recipient_email` VARCHAR(191) NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `template_type` VARCHAR(80) NOT NULL DEFAULT 'general',
    `mode` ENUM('smtp', 'simulation') NOT NULL DEFAULT 'simulation',
    `status` ENUM('sent', 'failed') NOT NULL DEFAULT 'sent',
    `error_message` TEXT NULL,
    `sent_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_email_logs_status_created` (`status`, `created_at`),
    KEY `idx_email_logs_recipient` (`recipient_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `customer_service_schedules` (`day_of_week`, `day_name_id`, `day_name_en`, `is_open`, `open_time`, `close_time`, `timezone`, `notes`) VALUES
(0, 'Minggu', 'Sunday', 0, NULL, NULL, 'Asia/Jakarta', 'Live Chat ditutup sepenuhnya pada hari Minggu; WhatsApp tetap tersedia.'),
(1, 'Senin', 'Monday', 1, '08:00:00', '20:00:00', 'Asia/Jakarta', 'Jam operasional reguler'),
(2, 'Selasa', 'Tuesday', 1, '08:00:00', '20:00:00', 'Asia/Jakarta', 'Jam operasional reguler'),
(3, 'Rabu', 'Wednesday', 1, '08:00:00', '20:00:00', 'Asia/Jakarta', 'Jam operasional reguler'),
(4, 'Kamis', 'Thursday', 1, '08:00:00', '20:00:00', 'Asia/Jakarta', 'Jam operasional reguler'),
(5, 'Jumat', 'Friday', 1, '08:00:00', '20:00:00', 'Asia/Jakarta', 'Jam operasional reguler'),
(6, 'Sabtu', 'Saturday', 1, '08:00:00', '20:00:00', 'Asia/Jakarta', 'Jam operasional reguler');

SET FOREIGN_KEY_CHECKS = 1;

