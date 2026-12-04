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
