<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\Flash;
use Core\View;
use Models\Admin;
use Models\User;
use Services\AuditService;

/**
 * Controller dashboard admin awal:
 * Ringkasan sistem, pengelolaan akun admin (hak akses setara), pengelolaan pelanggan,
 * aktivasi/deaktivasi akun, dan audit log aktivitas admin.
 */
final class AdminDashboardController
{
    private Admin $adminModel;
    private User $userModel;
    private AuditService $audit;

    public function __construct()
    {
        $this->adminModel = new Admin();
        $this->userModel = new User();
        $this->audit = new AuditService();
    }

    public function index(): void
    {
        $admin = $this->requireCurrentAdmin();

        $totalUsers = (int) (Database::query('SELECT COUNT(*) FROM users WHERE deleted_at IS NULL')->fetchColumn() ?: 0);
        $activeUsers = (int) (Database::query("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND status = 'active'")->fetchColumn() ?: 0);
        $totalAdmins = (int) (Database::query('SELECT COUNT(*) FROM admins WHERE deleted_at IS NULL')->fetchColumn() ?: 0);
        $totalOrders = (int) (Database::query('SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL')->fetchColumn() ?: 0);
        $totalInvitations = (int) (Database::query('SELECT COUNT(*) FROM invitations WHERE deleted_at IS NULL')->fetchColumn() ?: 0);

        $recentLogs = Database::query(
            "SELECT l.*, a.name AS admin_name, u.full_name AS user_name
             FROM audit_logs l
             LEFT JOIN admins a ON l.actor_type = 'admin' AND a.id = l.actor_id
             LEFT JOIN users u ON l.actor_type = 'user' AND u.id = l.actor_id
             ORDER BY l.id DESC
             LIMIT 8"
        )->fetchAll();

        View::render('admin/dashboard', [
            'pageTitle' => (current_lang() === 'en' ? 'Admin Dashboard' : 'Dashboard Admin') . ' — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'stats' => [
                'users_total' => $totalUsers,
                'users_active' => $activeUsers,
                'admins_total' => $totalAdmins,
                'orders_total' => $totalOrders,
                'invitations_total' => $totalInvitations,
            ],
            'recentLogs' => $recentLogs,
        ]);
    }

    public function admins(): void
    {
        $admin = $this->requireCurrentAdmin();
        $admins = $this->adminModel->findAll([], 'id ASC', 200);

        View::render('admin/admins', [
            'pageTitle' => (current_lang() === 'en' ? 'Admin Accounts' : 'Kelola Akun Admin') . ' — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'admins' => $admins,
        ]);
    }

    public function createAdmin(): void
    {
        $currentAdmin = $this->requireCurrentAdmin();
        $actorId = (int) $currentAdmin['id'];

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        Flash::setOld(['name' => $name, 'email' => $email]);

        if ($name === '' || mb_strlen($name) < 2) {
            Flash::set('error', 'Nama admin minimal 2 karakter.');
            redirect('/admin/admins');
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Flash::set('error', 'Format email admin tidak valid.');
            redirect('/admin/admins');
        }

        if (strlen($password) < 8 || preg_match('/[A-Za-z]/', $password) !== 1 || preg_match('/[0-9]/', $password) !== 1) {
            Flash::set('error', 'Password admin minimal 8 karakter serta mengandung huruf dan angka.');
            redirect('/admin/admins');
        }

        if ($this->adminModel->findByEmail($email) !== null) {
            Flash::set('error', 'Email admin sudah terdaftar.');
            redirect('/admin/admins');
        }

        $newAdminId = $this->adminModel->create([
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'admin',
            'is_active' => 1,
        ]);

        Flash::clearOld();
        $this->audit->log('admin', $actorId, 'admin_created', 'admins', $newAdminId, null, [
            'name' => $name,
            'email' => $email,
            'role' => 'admin',
        ]);

        Flash::set('success', 'Akun admin baru berhasil ditambahkan dengan hak akses setara.');
        redirect('/admin/admins');
    }

    /**
     * @param array<string, string> $params
     */
    public function toggleAdminStatus(array $params): void
    {
        $currentAdmin = $this->requireCurrentAdmin();
        $actorId = (int) $currentAdmin['id'];
        $targetId = (int) ($params['id'] ?? 0);

        if ($targetId === $actorId) {
            Flash::set('error', 'Anda tidak dapat menonaktifkan akun admin Anda sendiri.');
            redirect('/admin/admins');
        }

        $target = $this->adminModel->find($targetId);
        if ($target === null) {
            Flash::set('error', 'Akun admin tidak ditemukan.');
            redirect('/admin/admins');
        }

        $oldActive = (int) $target['is_active'];
        $newActive = $oldActive === 1 ? 0 : 1;

        $this->adminModel->update($targetId, ['is_active' => $newActive]);
        $this->audit->log(
            'admin',
            $actorId,
            $newActive === 1 ? 'admin_activated' : 'admin_deactivated',
            'admins',
            $targetId,
            ['is_active' => $oldActive],
            ['is_active' => $newActive]
        );

        Flash::set('success', $newActive === 1 ? 'Akun admin berhasil diaktifkan.' : 'Akun admin berhasil dinonaktifkan.');
        redirect('/admin/admins');
    }

    public function customers(): void
    {
        $admin = $this->requireCurrentAdmin();
        $q = trim((string) ($_GET['q'] ?? ''));

        if ($q !== '') {
            $like = '%' . $q . '%';
            $customers = Database::query(
                'SELECT * FROM users
                 WHERE deleted_at IS NULL AND (full_name LIKE :q1 OR email LIKE :q2)
                 ORDER BY id DESC
                 LIMIT 200',
                ['q1' => $like, 'q2' => $like]
            )->fetchAll();
        } else {
            $customers = $this->userModel->findAll([], 'id DESC', 200);
        }

        View::render('admin/customers', [
            'pageTitle' => (current_lang() === 'en' ? 'Manage Customers' : 'Kelola Pelanggan') . ' — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'customers' => $customers,
            'search' => $q,
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function toggleCustomerStatus(array $params): void
    {
        $currentAdmin = $this->requireCurrentAdmin();
        $actorId = (int) $currentAdmin['id'];
        $targetId = (int) ($params['id'] ?? 0);

        $customer = $this->userModel->find($targetId);
        if ($customer === null) {
            Flash::set('error', 'Akun pelanggan tidak ditemukan.');
            redirect('/admin/customers');
        }

        $oldStatus = (string) $customer['status'];
        $newStatus = $oldStatus === 'active' ? 'suspended' : 'active';
        $updatePayload = ['status' => $newStatus];
        if ($newStatus === 'active' && empty($customer['email_verified_at'])) {
            $updatePayload['email_verified_at'] = date('Y-m-d H:i:s');
        }

        $this->userModel->update($targetId, $updatePayload);
        $this->audit->log(
            'admin',
            $actorId,
            $newStatus === 'active' ? 'customer_activated' : 'customer_deactivated',
            'users',
            $targetId,
            ['status' => $oldStatus],
            ['status' => $newStatus]
        );

        Flash::set('success', $newStatus === 'active' ? 'Akun pelanggan diaktifkan.' : 'Akun pelanggan dinonaktifkan.');
        redirect('/admin/customers');
    }

    public function auditLogs(): void
    {
        $admin = $this->requireCurrentAdmin();

        $logs = Database::query(
            "SELECT l.*, a.name AS admin_name, a.email AS admin_email, u.full_name AS user_name, u.email AS user_email
             FROM audit_logs l
             LEFT JOIN admins a ON l.actor_type = 'admin' AND a.id = l.actor_id
             LEFT JOIN users u ON l.actor_type = 'user' AND u.id = l.actor_id
             ORDER BY l.id DESC
             LIMIT 100"
        )->fetchAll();

        View::render('admin/audit-logs', [
            'pageTitle' => (current_lang() === 'en' ? 'Admin Audit Logs' : 'Audit Log Aktivitas') . ' — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'logs' => $logs,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function requireCurrentAdmin(): array
    {
        $adminId = (int) ($_SESSION['auth_admin_id'] ?? 0);
        $admin = $adminId > 0 ? $this->adminModel->find($adminId) : null;
        if ($admin === null) {
            redirect('/admin/login');
        }

        return $admin;
    }
}
