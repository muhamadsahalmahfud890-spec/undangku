<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\Flash;
use Core\Translator;
use Core\View;
use Models\Favorite;
use Models\User;
use Services\AuditService;

/**
 * Controller dashboard pelanggan: ringkasan, riwayat pesanan, daftar undangan,
 * template favorit, dan pengaturan profil.
 */
final class CustomerDashboardController
{
    private User $userModel;
    private AuditService $audit;

    public function __construct()
    {
        $this->userModel = new User();
        $this->audit = new AuditService();
    }

    public function index(): void
    {
        $user = $this->requireCurrentUser();
        $userId = (int) $user['id'];

        $orderCount = (int) (Database::query(
            'SELECT COUNT(*) FROM orders WHERE user_id = :uid AND deleted_at IS NULL',
            ['uid' => $userId]
        )->fetchColumn() ?: 0);

        $invCount = (int) (Database::query(
            'SELECT COUNT(*) FROM invitations WHERE user_id = :uid AND deleted_at IS NULL',
            ['uid' => $userId]
        )->fetchColumn() ?: 0);

        $favCount = (int) (Database::query(
            'SELECT COUNT(*) FROM favorites WHERE user_id = :uid',
            ['uid' => $userId]
        )->fetchColumn() ?: 0);

        $recentOrders = Database::query(
            'SELECT o.*, p.name_id AS package_name_id, p.name_en AS package_name_en, t.name_id AS template_name_id
             FROM orders o
             LEFT JOIN packages p ON p.id = o.package_id
             LEFT JOIN templates t ON t.id = o.template_id
             WHERE o.user_id = :uid AND o.deleted_at IS NULL
             ORDER BY o.id DESC
             LIMIT 5',
            ['uid' => $userId]
        )->fetchAll();

        $notifications = Database::query(
            'SELECT * FROM notifications WHERE user_id = :uid ORDER BY id DESC LIMIT 5',
            ['uid' => $userId]
        )->fetchAll();

        View::render('dashboard/index', [
            'pageTitle' => (current_lang() === 'en' ? 'Customer Dashboard' : 'Dashboard Pelanggan') . ' — ' . config('app.name', 'UndangKu'),
            'user' => $user,
            'stats' => [
                'orders' => $orderCount,
                'invitations' => $invCount,
                'favorites' => $favCount,
            ],
            'recentOrders' => $recentOrders,
            'notifications' => $notifications,
        ]);
    }

    public function transactions(): void
    {
        $user = $this->requireCurrentUser();
        $userId = (int) $user['id'];

        $transactions = Database::query(
            'SELECT pt.*, o.order_number, o.status AS order_status, o.expires_at,
                    (SELECT pp.id FROM payment_proofs pp WHERE pp.payment_transaction_id = pt.id ORDER BY pp.id DESC LIMIT 1) AS latest_proof_id,
                    (SELECT pp.verification_status FROM payment_proofs pp WHERE pp.payment_transaction_id = pt.id ORDER BY pp.id DESC LIMIT 1) AS proof_status
             FROM payment_transactions pt
             INNER JOIN orders o ON o.id = pt.order_id
             WHERE pt.user_id = :uid
             ORDER BY pt.id DESC',
            ['uid' => $userId]
        )->fetchAll();

        $notifications = Database::query(
            'SELECT * FROM notifications WHERE user_id = :uid ORDER BY id DESC LIMIT 10',
            ['uid' => $userId]
        )->fetchAll();

        View::render('dashboard/transactions', [
            'pageTitle' => (current_lang() === 'en' ? 'Transaction History' : 'Riwayat Transaksi') . ' — ' . config('app.name', 'UndangKu'),
            'user' => $user,
            'transactions' => $transactions,
            'notifications' => $notifications,
        ]);
    }

    public function orders(): void
    {
        $user = $this->requireCurrentUser();
        $userId = (int) $user['id'];

        $orders = Database::query(
            'SELECT o.*,
                    oi.item_name_snapshot,
                    oi.template_name_snapshot,
                    oi.unit_price_snapshot,
                    oi.total_price_snapshot,
                    oi.duration_days_snapshot
             FROM orders o
             LEFT JOIN order_items oi ON oi.order_id = o.id
             WHERE o.user_id = :uid AND o.deleted_at IS NULL
             ORDER BY o.id DESC',
            ['uid' => $userId]
        )->fetchAll();

        View::render('dashboard/orders', [
            'pageTitle' => (current_lang() === 'en' ? 'Order History' : 'Riwayat Pesanan') . ' — ' . config('app.name', 'UndangKu'),
            'user' => $user,
            'orders' => $orders,
        ]);
    }

    public function invitations(): void
    {
        $user = $this->requireCurrentUser();
        $userId = (int) $user['id'];

        $invitations = Database::query(
            'SELECT i.*, t.name_id AS template_name_id, t.name_en AS template_name_en,
                    (SELECT COUNT(*) FROM rsvps r WHERE r.invitation_id = i.id) AS rsvp_count
             FROM invitations i
             INNER JOIN templates t ON t.id = i.template_id
             WHERE i.user_id = :uid AND i.deleted_at IS NULL
             ORDER BY i.id DESC',
            ['uid' => $userId]
        )->fetchAll();

        View::render('dashboard/invitations', [
            'pageTitle' => (current_lang() === 'en' ? 'My Invitations' : 'Daftar Undangan') . ' — ' . config('app.name', 'UndangKu'),
            'user' => $user,
            'invitations' => $invitations,
        ]);
    }

    public function favorites(): void
    {
        $user = $this->requireCurrentUser();
        $userId = (int) $user['id'];

        $favorites = Database::query(
            'SELECT f.id AS favorite_id, f.created_at AS favorited_at,
                    t.id AS template_id, t.code, t.name_id, t.name_en, t.slug, t.status,
                    c.name_id AS category_name_id, c.name_en AS category_name_en
             FROM favorites f
             INNER JOIN templates t ON t.id = f.template_id
             INNER JOIN template_categories c ON c.id = t.category_id
             WHERE f.user_id = :uid AND t.deleted_at IS NULL
             ORDER BY f.id DESC',
            ['uid' => $userId]
        )->fetchAll();

        View::render('dashboard/favorites', [
            'pageTitle' => (current_lang() === 'en' ? 'Favorite Templates' : 'Template Favorit') . ' — ' . config('app.name', 'UndangKu'),
            'user' => $user,
            'favorites' => $favorites,
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function removeFavorite(array $params): void
    {
        $user = $this->requireCurrentUser();
        $favId = (int) ($params['id'] ?? 0);

        $favModel = new Favorite();
        $fav = $favModel->find($favId);

        if ($fav !== null && (int) $fav['user_id'] === (int) $user['id']) {
            $favModel->delete($favId);
            Flash::set('success', current_lang() === 'en' ? 'Template removed from favorites.' : 'Template dihapus dari daftar favorit.');
        }

        redirect('/dashboard/favorites');
    }

    public function profile(): void
    {
        $user = $this->requireCurrentUser();

        View::render('dashboard/profile', [
            'pageTitle' => (current_lang() === 'en' ? 'Profile Settings' : 'Pengaturan Profil') . ' — ' . config('app.name', 'UndangKu'),
            'user' => $user,
        ]);
    }

    public function updateProfile(): void
    {
        $user = $this->requireCurrentUser();
        $userId = (int) $user['id'];

        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $preferredLang = in_array($_POST['preferred_lang'] ?? 'id', ['id', 'en'], true) ? (string) $_POST['preferred_lang'] : 'id';
        $twoFactor = isset($_POST['two_factor_enabled']) ? 1 : 0;

        if ($fullName === '' || mb_strlen($fullName) < 2) {
            Flash::set('error', current_lang() === 'en' ? 'Full name must be at least 2 characters.' : 'Nama lengkap minimal 2 karakter.');
            redirect('/dashboard/profile');
        }

        $this->userModel->update($userId, [
            'full_name' => $fullName,
            'phone' => $phone !== '' ? $phone : null,
            'preferred_lang' => $preferredLang,
            'two_factor_enabled' => $twoFactor,
        ]);

        $_SESSION['auth_user_name'] = $fullName;
        Translator::setLang($preferredLang);

        $this->audit->log('user', $userId, 'profile_updated', 'users', $userId);
        Flash::set('success', current_lang() === 'en' ? 'Profile updated successfully.' : 'Profil berhasil diperbarui.');
        redirect('/dashboard/profile');
    }

    public function updatePassword(): void
    {
        $user = $this->requireCurrentUser();
        $userId = (int) $user['id'];

        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['new_password_confirmation'] ?? '');

        if (!empty($user['password_hash']) && !password_verify($currentPassword, (string) $user['password_hash'])) {
            Flash::set('error', current_lang() === 'en' ? 'Current password is incorrect.' : 'Password saat ini salah.');
            redirect('/dashboard/profile');
        }

        if (strlen($newPassword) < 8 || preg_match('/[A-Za-z]/', $newPassword) !== 1 || preg_match('/[0-9]/', $newPassword) !== 1) {
            Flash::set('error', current_lang() === 'en'
                ? 'New password must be at least 8 characters and include letters and numbers.'
                : 'Password baru minimal 8 karakter serta mengandung huruf dan angka.');
            redirect('/dashboard/profile');
        }

        if (!hash_equals($newPassword, $confirm)) {
            Flash::set('error', current_lang() === 'en' ? 'New password confirmation does not match.' : 'Konfirmasi password baru tidak cocok.');
            redirect('/dashboard/profile');
        }

        $provider = !empty($user['google_id']) ? 'both' : (string) ($user['auth_provider'] ?? 'local');
        $this->userModel->update($userId, [
            'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
            'auth_provider' => $provider,
        ]);

        $this->audit->log('user', $userId, 'password_changed', 'users', $userId);
        Flash::set('success', current_lang() === 'en' ? 'Password updated successfully.' : 'Password berhasil diubah.');
        redirect('/dashboard/profile');
    }

    /**
     * @return array<string, mixed>
     */
    private function requireCurrentUser(): array
    {
        $userId = (int) ($_SESSION['auth_user_id'] ?? 0);
        $user = $userId > 0 ? $this->userModel->find($userId) : null;
        if ($user === null) {
            redirect('/login');
        }

        return $user;
    }
}
