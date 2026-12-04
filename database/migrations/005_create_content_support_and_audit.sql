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
