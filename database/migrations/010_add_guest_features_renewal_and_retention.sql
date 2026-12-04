-- Migration 010: Batas RSVP, token verifikasi update RSVP, perpanjangan masa aktif, dan retensi soft delete 30 hari

ALTER TABLE `invitations`
    ADD COLUMN `rsvp_deadline` DATETIME NULL AFTER `expires_at`,
    ADD COLUMN `rsvp_max_guests` INT UNSIGNED NULL AFTER `rsvp_deadline`,
    ADD COLUMN `purge_after` DATETIME NULL AFTER `deleted_at`,
    ADD KEY `idx_invitations_purge_after` (`purge_after`);

ALTER TABLE `rsvps`
    ADD COLUMN `verification_token_hash` CHAR(64) NULL AFTER `ip_address`,
    ADD KEY `idx_rsvps_token_hash` (`verification_token_hash`);

ALTER TABLE `orders`
    ADD COLUMN `order_type` ENUM('initial', 'renewal') NOT NULL DEFAULT 'initial' AFTER `order_number`,
    ADD COLUMN `renewal_invitation_id` BIGINT UNSIGNED NULL AFTER `template_id`,
    ADD KEY `idx_orders_renewal_inv_id` (`renewal_invitation_id`),
    ADD CONSTRAINT `fk_orders_renewal_invitation`
        FOREIGN KEY (`renewal_invitation_id`) REFERENCES `invitations` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE;
