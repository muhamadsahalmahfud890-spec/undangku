-- Migration 012: Tahap 9 - Live Chat token/reopen, pelacakan pengingat masa aktif, log pengiriman email, dan seed jadwal CS default

ALTER TABLE `live_chat_conversations`
    ADD COLUMN IF NOT EXISTS `guest_token_hash` CHAR(64) NULL AFTER `guest_email`,
    ADD COLUMN IF NOT EXISTS `reopened_at` DATETIME NULL AFTER `closed_at`;

ALTER TABLE `invitations`
    ADD COLUMN IF NOT EXISTS `reminder_7d_sent_at` DATETIME NULL AFTER `expires_at`,
    ADD COLUMN IF NOT EXISTS `reminder_3d_sent_at` DATETIME NULL AFTER `reminder_7d_sent_at`;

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

-- Jadwal default Customer Service: Senin-Sabtu 08:00-20:00 WIB, Minggu Offline
INSERT IGNORE INTO `customer_service_schedules` (`day_of_week`, `day_name_id`, `day_name_en`, `is_open`, `open_time`, `close_time`, `timezone`, `notes`) VALUES
(0, 'Minggu', 'Sunday', 0, NULL, NULL, 'Asia/Jakarta', 'Live Chat ditutup sepenuhnya pada hari Minggu; WhatsApp tetap tersedia.'),
(1, 'Senin', 'Monday', 1, '08:00:00', '20:00:00', 'Asia/Jakarta', 'Jam operasional reguler'),
(2, 'Selasa', 'Tuesday', 1, '08:00:00', '20:00:00', 'Asia/Jakarta', 'Jam operasional reguler'),
(3, 'Rabu', 'Wednesday', 1, '08:00:00', '20:00:00', 'Asia/Jakarta', 'Jam operasional reguler'),
(4, 'Kamis', 'Thursday', 1, '08:00:00', '20:00:00', 'Asia/Jakarta', 'Jam operasional reguler'),
(5, 'Jumat', 'Friday', 1, '08:00:00', '20:00:00', 'Asia/Jakarta', 'Jam operasional reguler'),
(6, 'Sabtu', 'Saturday', 1, '08:00:00', '20:00:00', 'Asia/Jakarta', 'Jam operasional reguler');
