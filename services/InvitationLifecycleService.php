<?php

declare(strict_types=1);

namespace Services;

use Core\Database;
use Models\InvitationPhoto;

/**
 * Pengelola siklus hidup undangan:
 * - Soft delete oleh pelanggan (URL langsung nonaktif, retensi 30 hari)
 * - Pemulihan oleh admin selama periode retensi 30 hari
 * - Penghapusan permanen setelah melewati batas retensi 30 hari
 */
final class InvitationLifecycleService
{
    public const RETENTION_DAYS = 30;

    private AuditService $audit;

    public function __construct()
    {
        $this->audit = new AuditService();
    }

    public function softDeleteByOwner(int $invitationId, int $userId): bool
    {
        $stmt = Database::query(
            'UPDATE invitations
             SET deleted_at = NOW(),
                 purge_after = DATE_ADD(NOW(), INTERVAL :days DAY)
             WHERE id = :id AND user_id = :uid AND deleted_at IS NULL',
            ['days' => self::RETENTION_DAYS, 'id' => $invitationId, 'uid' => $userId]
        );

        if ($stmt->rowCount() > 0) {
            $this->audit->log('user', $userId, 'invitation_soft_deleted', 'invitations', $invitationId, null, [
                'retention_days' => self::RETENTION_DAYS,
            ]);
            return true;
        }

        return false;
    }

    public function restoreByAdmin(int $invitationId, int $adminId): bool
    {
        $stmt = Database::query(
            'UPDATE invitations
             SET deleted_at = NULL,
                 purge_after = NULL
             WHERE id = :id
               AND deleted_at IS NOT NULL
               AND (purge_after IS NULL OR purge_after > NOW())',
            ['id' => $invitationId]
        );

        if ($stmt->rowCount() > 0) {
            $this->audit->log('admin', $adminId, 'invitation_restored', 'invitations', $invitationId);
            return true;
        }

        return false;
    }

    public function purgeExpired(?int $adminId = null): int
    {
        $rows = Database::query(
            'SELECT id FROM invitations
             WHERE deleted_at IS NOT NULL
               AND purge_after IS NOT NULL
               AND purge_after <= NOW()'
        )->fetchAll();

        $editorService = new InvitationEditorService();
        $photoModel = new InvitationPhoto();
        $purged = 0;

        foreach ($rows as $row) {
            $invId = (int) $row['id'];
            $photos = $photoModel->findAll(['invitation_id' => $invId], 'id ASC', 20);
            foreach ($photos as $ph) {
                $editorService->deleteLocalPhotoFile((string) $ph['file_path']);
            }

            Database::query('DELETE FROM invitations WHERE id = :id', ['id' => $invId]);
            $this->audit->log(
                $adminId !== null ? 'admin' : 'system',
                $adminId,
                'invitation_purged_permanently',
                'invitations',
                $invId
            );
            $purged++;
        }

        return $purged;
    }
}
