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
