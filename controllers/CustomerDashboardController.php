<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\Flash;
use Core\Translator;
use Core\View;
use Models\Favorite;
use Models\Order;
use Models\Review;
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

        $reminderFlag = dirname(__DIR__) . '/storage/last_reminder_check.txt';
        $lastRun = is_file($reminderFlag) ? (int) @file_get_contents($reminderFlag) : 0;
        if (time() - $lastRun >= 900) {
            @file_put_contents($reminderFlag, (string) time());
            try {
                (new \Services\NotificationService())->sendExpiryReminders();
            } catch (\Throwable) {
                // Jangan blokir dashboard jika pengingat gagal
            }
        }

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

    public function reviews(): void
    {
        $user = $this->requireCurrentUser();
        $userId = (int) $user['id'];

        $paidOrders = Database::query(
            "SELECT o.id, o.order_number, o.template_id, t.name_id AS template_name_id
             FROM orders o
             LEFT JOIN templates t ON t.id = o.template_id
             WHERE o.user_id = :uid AND o.status = 'paid' AND o.deleted_at IS NULL
             ORDER BY o.id DESC",
            ['uid' => $userId]
        )->fetchAll();

        $myReviews = Database::query(
            'SELECT r.*, o.order_number, t.name_id AS template_name_id
             FROM reviews r
             LEFT JOIN orders o ON o.id = r.order_id
             LEFT JOIN templates t ON t.id = r.template_id
             WHERE r.user_id = :uid AND r.deleted_at IS NULL
             ORDER BY r.id DESC',
            ['uid' => $userId]
        )->fetchAll();

        View::render('dashboard/reviews', [
            'pageTitle' => (current_lang() === 'en' ? 'My Reviews' : 'Ulasan Saya') . ' — ' . config('app.name', 'UndangKu'),
            'user' => $user,
            'paidOrders' => $paidOrders,
            'myReviews' => $myReviews,
        ]);
    }

    public function storeReview(): void
    {
        $user = $this->requireCurrentUser();
        $userId = (int) $user['id'];

        $orderId = (int) ($_POST['order_id'] ?? 0);
        $rating = (int) ($_POST['rating'] ?? 5);
        $comment = trim((string) ($_POST['comment'] ?? ''));

        $order = (new Order())->find($orderId);
        if ($order === null || (int) $order['user_id'] !== $userId || ($order['status'] ?? '') !== 'paid') {
            Flash::set('error', 'Hanya pelanggan dengan pesanan berbayar yang dapat memberikan review.');
            redirect('/dashboard/reviews');
        }

        if ($rating < 1 || $rating > 5 || $comment === '') {
            Flash::set('error', 'Rating (1-5) dan komentar wajib diisi.');
            redirect('/dashboard/reviews');
        }

        $dup = Database::query(
            'SELECT id FROM reviews WHERE user_id = :uid AND order_id = :oid AND deleted_at IS NULL LIMIT 1',
            ['uid' => $userId, 'oid' => $orderId]
        )->fetch();
        if (is_array($dup)) {
            Flash::set('error', 'Anda sudah memberikan review untuk pesanan ini.');
            redirect('/dashboard/reviews');
        }

        (new Review())->create([
            'user_id' => $userId,
            'template_id' => $order['template_id'],
            'order_id' => $orderId,
            'rating' => $rating,
            'comment' => $comment,
            'is_published' => 0,
        ]);

        Flash::set('success', 'Review Anda dikirim dan menunggu persetujuan admin untuk tampil publik.');
        redirect('/dashboard/reviews');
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
