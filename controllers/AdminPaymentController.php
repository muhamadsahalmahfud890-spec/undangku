<?php

declare(strict_types=1);

namespace Controllers;

use Core\App;
use Core\Database;
use Core\Flash;
use Core\View;
use Models\Admin;
use Models\Order;
use Models\OrderItem;
use Models\PaymentChannel;
use Models\PaymentProof;
use Models\PaymentTransaction;
use Models\Voucher;
use Services\AuditService;
use Services\PaymentVerificationService;
use Services\StorageService;

/**
 * Controller admin untuk manajemen pesanan, verifikasi bukti pembayaran,
 * riwayat transaksi, pengelolaan QRIS/bank, dan voucher.
 */
final class AdminPaymentController
{
    private Order $orderModel;
    private PaymentTransaction $txModel;
    private PaymentProof $proofModel;
    private PaymentChannel $channelModel;
    private Voucher $voucherModel;
    private PaymentVerificationService $verificationService;
    private StorageService $storageService;
    private AuditService $audit;

    public function __construct()
    {
        $this->orderModel = new Order();
        $this->txModel = new PaymentTransaction();
        $this->proofModel = new PaymentProof();
        $this->channelModel = new PaymentChannel();
        $this->voucherModel = new Voucher();
        $this->verificationService = new PaymentVerificationService();
        $this->storageService = new StorageService();
        $this->audit = new AuditService();
    }

    public function orders(): void
    {
        $admin = $this->requireAdmin();
        $statusFilter = trim((string) ($_GET['status'] ?? ''));

        // Sinkronisasi kedaluwarsa pesanan pending yang melewati 1x24 jam
        $pendingExpired = Database::query(
            "SELECT * FROM orders WHERE status = 'pending_payment' AND expires_at IS NOT NULL AND expires_at <= NOW() AND deleted_at IS NULL"
        )->fetchAll();
        foreach ($pendingExpired as $expOrder) {
            $this->verificationService->syncExpiration($expOrder);
        }

        if ($statusFilter !== '') {
            $orders = Database::query(
                'SELECT o.*, u.full_name AS customer_name, u.email AS customer_email
                 FROM orders o
                 INNER JOIN users u ON u.id = o.user_id
                 WHERE o.deleted_at IS NULL AND o.status = :status
                 ORDER BY o.id DESC
                 LIMIT 200',
                ['status' => $statusFilter]
            )->fetchAll();
        } else {
            $orders = Database::query(
                'SELECT o.*, u.full_name AS customer_name, u.email AS customer_email
                 FROM orders o
                 INNER JOIN users u ON u.id = o.user_id
                 WHERE o.deleted_at IS NULL
                 ORDER BY o.id DESC
                 LIMIT 200'
            )->fetchAll();
        }

        View::render('admin/orders/index', [
            'pageTitle' => 'Kelola Pesanan & Pembayaran — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'orders' => $orders,
            'statusFilter' => $statusFilter,
        ]);
    }

    /** @param array<string, string> $params */
    public function showOrder(array $params): void
    {
        $admin = $this->requireAdmin();
        $orderId = (int) ($params['id'] ?? 0);
        $order = $this->orderModel->find($orderId);
        if ($order === null) {
            Flash::set('error', 'Pesanan tidak ditemukan.');
            redirect('/admin/orders');
        }

        $order = $this->verificationService->syncExpiration($order);
        $items = (new OrderItem())->findAll(['order_id' => $orderId], 'id ASC', 20);
        $transactions = $this->txModel->findAll(['order_id' => $orderId], 'id DESC', 20);
        $proofs = $this->proofModel->findAll(['order_id' => $orderId], 'id DESC', 20);
        $customer = Database::query('SELECT id, full_name, email FROM users WHERE id = :id LIMIT 1', ['id' => (int) $order['user_id']])->fetch();

        View::render('admin/orders/show', [
            'pageTitle' => 'Detail Pesanan ' . $order['order_number'] . ' — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'order' => $order,
            'customer' => $customer ?: [],
            'items' => $items,
            'transactions' => $transactions,
            'proofs' => $proofs,
        ]);
    }

    /** @param array<string, string> $params */
    public function viewProof(array $params): void
    {
        $this->requireAdmin();
        $proofId = (int) ($params['id'] ?? 0);
        $proof = $this->proofModel->find($proofId);
        if ($proof === null) {
            http_response_code(404);
            exit('Not Found');
        }

        $bytes = $this->storageService->readPaymentProofBytes((string) $proof['storage_driver'], (string) $proof['object_path']);
        if ($bytes === null) {
            http_response_code(404);
            exit('File Not Found');
        }

        header('Content-Type: ' . (string) $proof['mime_type']);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=300');
        echo $bytes;
    }

    /** @param array<string, string> $params */
    public function approvePayment(array $params): void
    {
        $admin = $this->requireAdmin();
        $txId = (int) ($params['txId'] ?? 0);
        $tx = $this->txModel->find($txId);
        $note = trim((string) ($_POST['admin_note'] ?? ''));

        $res = $this->verificationService->approve($txId, (int) $admin['id'], $note);
        Flash::set($res['ok'] ? 'success' : 'error', $res['message']);

        $orderId = $tx !== null ? (int) $tx['order_id'] : 0;
        redirect($orderId > 0 ? '/admin/orders/' . $orderId : '/admin/orders');
    }

    /** @param array<string, string> $params */
    public function rejectPayment(array $params): void
    {
        $admin = $this->requireAdmin();
        $txId = (int) ($params['txId'] ?? 0);
        $tx = $this->txModel->find($txId);
        $reason = trim((string) ($_POST['rejection_reason'] ?? ''));

        $res = $this->verificationService->reject($txId, (int) $admin['id'], $reason);
        Flash::set($res['ok'] ? 'success' : 'error', $res['message']);

        $orderId = $tx !== null ? (int) $tx['order_id'] : 0;
        redirect($orderId > 0 ? '/admin/orders/' . $orderId : '/admin/orders');
    }

    public function transactions(): void
    {
        $admin = $this->requireAdmin();
        $transactions = Database::query(
            'SELECT pt.*, o.order_number, o.status AS order_status, u.full_name AS customer_name, u.email AS customer_email
             FROM payment_transactions pt
             INNER JOIN orders o ON o.id = pt.order_id
             INNER JOIN users u ON u.id = pt.user_id
             ORDER BY pt.id DESC
             LIMIT 200'
        )->fetchAll();

        View::render('admin/transactions/index', [
            'pageTitle' => 'Riwayat Transaksi — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'transactions' => $transactions,
        ]);
    }

    public function channels(): void
    {
        $admin = $this->requireAdmin();
        $channels = $this->channelModel->findAll([], 'sort_order ASC', 100);

        View::render('admin/qris/index', [
            'pageTitle' => 'Kelola QRIS & Rekening — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'channels' => $channels,
        ]);
    }

    public function storeChannel(): void
    {
        $admin = $this->requireAdmin();
        $type = in_array($_POST['channel_type'] ?? '', ['bank_transfer', 'qris'], true) ? (string) $_POST['channel_type'] : 'bank_transfer';
        $name = trim((string) ($_POST['name'] ?? ''));
        $accNum = trim((string) ($_POST['account_number'] ?? ''));
        $accHolder = trim((string) ($_POST['account_holder_name'] ?? ''));
        $qrisUrl = trim((string) ($_POST['qris_image_path'] ?? ''));
        $instructions = trim((string) ($_POST['instructions'] ?? ''));

        if ($name === '') {
            Flash::set('error', 'Nama saluran pembayaran wajib diisi.');
            redirect('/admin/qris');
        }

        $uploadedQris = $this->handleQrisUpload('qris_file');
        if ($uploadedQris !== null) {
            $qrisUrl = $uploadedQris;
        }

        $id = $this->channelModel->create([
            'channel_type' => $type,
            'name' => $name,
            'account_number' => $accNum !== '' ? $accNum : null,
            'account_holder_name' => $accHolder !== '' ? $accHolder : null,
            'qris_image_path' => $qrisUrl !== '' ? $qrisUrl : null,
            'instructions' => $instructions !== '' ? $instructions : null,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        ]);

        $this->audit->log('admin', (int) $admin['id'], 'payment_channel_created', 'payment_channels', $id, null, ['type' => $type, 'name' => $name]);
        Flash::set('success', 'Saluran pembayaran berhasil ditambahkan.');
        redirect('/admin/qris');
    }

    /** @param array<string, string> $params */
    public function toggleChannel(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $ch = $this->channelModel->find($id);
        if ($ch !== null) {
            $next = (int) $ch['is_active'] === 1 ? 0 : 1;
            $this->channelModel->update($id, ['is_active' => $next]);
            $this->audit->log('admin', (int) $admin['id'], 'payment_channel_toggled', 'payment_channels', $id, null, ['is_active' => $next]);
            Flash::set('success', 'Status saluran pembayaran diperbarui.');
        }
        redirect('/admin/qris');
    }

    /** @param array<string, string> $params */
    public function deleteChannel(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        if ($this->channelModel->softDelete($id)) {
            $this->audit->log('admin', (int) $admin['id'], 'payment_channel_deleted', 'payment_channels', $id);
            Flash::set('success', 'Saluran pembayaran dihapus.');
        }
        redirect('/admin/qris');
    }

    public function vouchers(): void
    {
        $admin = $this->requireAdmin();
        $vouchers = $this->voucherModel->findAll([], 'id DESC', 200);

        View::render('admin/vouchers/index', [
            'pageTitle' => 'Kelola Voucher — ' . config('app.name', 'UndangKu'),
            'admin' => $admin,
            'vouchers' => $vouchers,
        ]);
    }

    public function storeVoucher(): void
    {
        $admin = $this->requireAdmin();
        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        $name = trim((string) ($_POST['name'] ?? ''));
        $type = in_array($_POST['discount_type'] ?? '', ['fixed', 'percentage'], true) ? (string) $_POST['discount_type'] : 'fixed';
        $val = max(0, (float) ($_POST['discount_value'] ?? 0));
        $maxDiscRaw = trim((string) ($_POST['max_discount_amount'] ?? ''));
        $minOrder = max(0, (float) ($_POST['min_order_amount'] ?? 0));
        $limitRaw = trim((string) ($_POST['usage_limit'] ?? ''));
        $startsAt = trim((string) ($_POST['starts_at'] ?? ''));
        $endsAt = trim((string) ($_POST['ends_at'] ?? ''));

        if ($code === '' || $name === '' || $val <= 0) {
            Flash::set('error', 'Kode, nama, dan nilai diskon voucher wajib diisi.');
            redirect('/admin/vouchers');
        }

        if ($type === 'percentage' && $val > 100) {
            Flash::set('error', 'Diskon persentase maksimal 100%.');
            redirect('/admin/vouchers');
        }

        if ($this->voucherModel->findOneBy('code', $code) !== null) {
            Flash::set('error', 'Kode voucher sudah ada.');
            redirect('/admin/vouchers');
        }

        $id = $this->voucherModel->create([
            'code' => $code,
            'name' => $name,
            'discount_type' => $type,
            'discount_value' => number_format($val, 2, '.', ''),
            'max_discount_amount' => $maxDiscRaw !== '' ? number_format(max(0, (float) $maxDiscRaw), 2, '.', '') : null,
            'min_order_amount' => number_format($minOrder, 2, '.', ''),
            'usage_limit' => $limitRaw !== '' ? max(1, (int) $limitRaw) : null,
            'used_count' => 0,
            'starts_at' => $startsAt !== '' ? str_replace('T', ' ', $startsAt) : null,
            'ends_at' => $endsAt !== '' ? str_replace('T', ' ', $endsAt) : null,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ]);

        $this->audit->log('admin', (int) $admin['id'], 'voucher_created', 'vouchers', $id, null, ['code' => $code]);
        Flash::set('success', 'Voucher berhasil ditambahkan.');
        redirect('/admin/vouchers');
    }

    /** @param array<string, string> $params */
    public function toggleVoucher(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        $v = $this->voucherModel->find($id);
        if ($v !== null) {
            $next = (int) $v['is_active'] === 1 ? 0 : 1;
            $this->voucherModel->update($id, ['is_active' => $next]);
            $this->audit->log('admin', (int) $admin['id'], 'voucher_toggled', 'vouchers', $id, null, ['is_active' => $next]);
            Flash::set('success', 'Status voucher diperbarui.');
        }
        redirect('/admin/vouchers');
    }

    /** @param array<string, string> $params */
    public function deleteVoucher(array $params): void
    {
        $admin = $this->requireAdmin();
        $id = (int) ($params['id'] ?? 0);
        if ($this->voucherModel->softDelete($id)) {
            $this->audit->log('admin', (int) $admin['id'], 'voucher_deleted', 'vouchers', $id);
            Flash::set('success', 'Voucher berhasil dihapus.');
        }
        redirect('/admin/vouchers');
    }

    private function handleQrisUpload(string $field): ?string
    {
        if (empty($_FILES[$field]['tmp_name']) || (int) ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $tmp = (string) $_FILES[$field]['tmp_name'];
        $size = (int) ($_FILES[$field]['size'] ?? 0);
        if ($size <= 0 || $size > 2097152) {
            return null;
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp);
        $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!is_string($mime) || !isset($extMap[$mime]) || @getimagesize($tmp) === false) {
            return null;
        }

        $dir = App::rootPath() . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'qris';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $name = 'qris_' . bin2hex(random_bytes(8)) . '.' . $extMap[$mime];
        if (!move_uploaded_file($tmp, $dir . DIRECTORY_SEPARATOR . $name)) {
            return null;
        }
        return '/uploads/qris/' . $name;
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
