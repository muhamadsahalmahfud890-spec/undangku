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
