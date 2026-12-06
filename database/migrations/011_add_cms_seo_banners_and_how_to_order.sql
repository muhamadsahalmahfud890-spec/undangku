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
