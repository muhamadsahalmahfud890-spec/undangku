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
