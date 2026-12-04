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
