<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\Flash;
use Core\View;
use Models\Admin;
use Services\InvitationLifecycleService;

/**
 * Controller admin untuk pengelolaan undangan terhapus (soft delete retensi 30 hari):
 * pemulihan dan penghapusan permanen.
 */
final class AdminInvitationController
{
    private InvitationLifecycleService $lifecycle;

    public function __construct()
    {
        $this->lifecycle = new InvitationLifecycleService();
    }

    public function deletedList(): void
    {
        $admin = $this->requireAdmin();
        $deleted = Database::query(
            'SELECT i.*, u.full_name AS owner_name, u.email AS owner_email
             FROM invitations i
             INNER JOIN users u ON u.id = i.user_id
             WHERE i.deleted_at IS NOT NULL
             ORDER BY i.deleted_at DESC'
        )->fetchAll();

        View::render('admin/invitations/deleted', [
            'pageTitle' => 'Retensi & Pemulihan Undangan — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'deletedInvitations' => $deleted,
        ]);
    }

    /** @param array<string, string> $params */
    public function restore(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);

        if ($this->lifecycle->restoreByAdmin($id, (int) $admin['id'])) {
            Flash::set('success', 'Undangan berhasil dipulihkan.');
        } else {
            Flash::set('error', 'Undangan gagal dipulihkan atau masa retensi 30 hari telah berakhir.');
        }

        redirect('/admin/invitations/deleted');
    }

    public function purgeExpired(): void
    {
        $admin = $this->requireAdmin();
        $count = $this->lifecycle->purgeExpired((int) $admin['id']);
        Flash::set('success', "Berhasil menghapus permanen {$count} undangan yang melewati masa retensi 30 hari.");
        redirect('/admin/invitations/deleted');
    }

    /** @return array<string, mixed> */
    private function requireAdmin(): array
    {
        $adminId = (int) ($_SESSION['auth_admin_id'] ?? 0);
        $admin = $adminId > 0 ? (new Admin())->find($adminId) : null;
        if ($admin === null) {
            redirect('/admin/login');
        }
        return $admin;
    }
}
