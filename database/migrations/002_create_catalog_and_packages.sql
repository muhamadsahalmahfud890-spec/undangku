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
