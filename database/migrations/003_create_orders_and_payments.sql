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
