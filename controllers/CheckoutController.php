<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\Flash;
use Core\View;
use Models\Invitation;
use Models\Order;
use Models\OrderItem;
use Models\Package;
use Models\PaymentChannel;
use Models\PaymentProof;
use Models\PaymentTransaction;
use Models\Template;
use Services\CheckoutService;
use Services\PaymentVerificationService;
use Services\StorageService;

/**
 * Controller checkout pesanan manual, penerapan voucher, halaman pembayaran,
 * countdown 1x24 jam, dan upload bukti pembayaran privat.
 */
final class CheckoutController
{
    private Invitation $invitationModel;
    private Order $orderModel;
    private CheckoutService $checkoutService;
    private PaymentVerificationService $verificationService;
    private StorageService $storageService;

    public function __construct()
    {
        $this->invitationModel = new Invitation();
        $this->orderModel = new Order();
        $this->checkoutService = new CheckoutService();
        $this->verificationService = new PaymentVerificationService();
        $this->storageService = new StorageService();
    }

    /**
     * @param array<string, string> $params
     */
    public function show(array $params): void
    {
        $userId = (int) ($_SESSION['auth_user_id'] ?? 0);
        $invitationId = (int) ($params['id'] ?? 0);
        $invitation = $this->invitationModel->find($invitationId);

        if ($invitation === null || (int) $invitation['user_id'] !== $userId) {
            Flash::set('error', 'Undangan tidak ditemukan.');
            redirect('/dashboard/invitations');
        }

        if ($invitation['order_id'] !== null) {
            $existingOrder = $this->orderModel->find((int) $invitation['order_id']);
            if ($existingOrder !== null) {
                redirect('/orders/' . (string) $existingOrder['order_number'] . '/pay');
            }
        }

        $template = (new Template())->find((int) $invitation['template_id']);
        $package = $invitation['package_id'] !== null ? (new Package())->findWithFeatures((int) $invitation['package_id']) : null;

        if ($template === null || ($template['status'] ?? '') !== 'active') {
            Flash::set('error', 'Template undangan tidak aktif dan tidak dapat di-checkout.');
            redirect('/editor/' . $invitationId);
        }

        if ($package === null || ($package['status'] ?? '') !== 'active') {
            Flash::set('error', 'Silakan pilih paket aktif pada editor sebelum checkout.');
            redirect('/editor/' . $invitationId);
        }

        $voucherCode = trim((string) ($_GET['voucher'] ?? ''));
        $pricing = $this->checkoutService->calculatePricing($template, $package, $voucherCode);

        View::render('checkout/show', [
            'pageTitle' => 'Checkout Pesanan — ' . config('app.name', 'UndangKu'),
            'invitation' => $invitation,
            'template' => $template,
            'package' => $package,
            'voucherCode' => $voucherCode,
            'pricing' => $pricing,
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function store(array $params): void
    {
        $userId = (int) ($_SESSION['auth_user_id'] ?? 0);
        $invitationId = (int) ($params['id'] ?? 0);
        $invitation = $this->invitationModel->find($invitationId);

        if ($invitation === null || (int) $invitation['user_id'] !== $userId) {
            Flash::set('error', 'Undangan tidak ditemukan.');
            redirect('/dashboard/invitations');
        }

        $paymentMethod = trim((string) ($_POST['payment_method'] ?? 'bank_transfer'));
        $voucherCode = trim((string) ($_POST['voucher_code'] ?? ''));
        $notes = trim((string) ($_POST['notes'] ?? ''));

        $res = $this->checkoutService->createOrder($invitation, $userId, $paymentMethod, $voucherCode, $notes);
        if (!$res['ok']) {
            Flash::set('error', $res['message']);
            redirect('/checkout/' . $invitationId . ($voucherCode !== '' ? '?voucher=' . urlencode($voucherCode) : ''));
        }

        Flash::set('success', 'Pesanan berhasil dibuat. Selesaikan pembayaran dalam 1x24 jam.');
        redirect('/orders/' . (string) $res['order_number'] . '/pay');
    }

    /**
     * @param array<string, string> $params
     */
    public function pay(array $params): void
    {
        $order = $this->requireOwnedOrder((string) ($params['orderNumber'] ?? ''));
        $order = $this->verificationService->syncExpiration($order);
        $orderId = (int) $order['id'];

        $items = (new OrderItem())->findAll(['order_id' => $orderId], 'id ASC', 20);
        $transactions = (new PaymentTransaction())->findAll(['order_id' => $orderId], 'id DESC', 10);
        $latestTx = $transactions[0] ?? null;
        $proofs = (new PaymentProof())->findAll(['order_id' => $orderId], 'id DESC', 20);
        $channels = (new PaymentChannel())->findAll(['is_active' => 1], 'sort_order ASC', 50);

        View::render('checkout/pay', [
            'pageTitle' => 'Pembayaran ' . $order['order_number'] . ' — ' . config('app.name', 'UndangKu'),
            'order' => $order,
            'items' => $items,
            'latestTx' => $latestTx,
            'proofs' => $proofs,
            'channels' => $channels,
            'gcsConfigured' => $this->storageService->isGcsConfigured(),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function uploadProof(array $params): void
    {
        $userId = (int) ($_SESSION['auth_user_id'] ?? 0);
        $order = $this->requireOwnedOrder((string) ($params['orderNumber'] ?? ''));
        $order = $this->verificationService->syncExpiration($order);
        $orderNumber = (string) $order['order_number'];

        if (($order['status'] ?? '') === 'expired') {
            Flash::set('error', 'Pesanan telah melewati batas waktu 1x24 jam (Expired) dan tidak dapat diaktifkan kembali.');
            redirect('/orders/' . $orderNumber . '/pay');
        }

        if (($order['status'] ?? '') === 'paid') {
            Flash::set('info', 'Pesanan ini sudah lunas.');
            redirect('/orders/' . $orderNumber . '/pay');
        }

        $orderId = (int) $order['id'];
        $paymentChannel = trim((string) ($_POST['payment_channel'] ?? ''));
        $paymentMethod = in_array($_POST['payment_method'] ?? '', ['bank_transfer', 'qris'], true)
            ? (string) $_POST['payment_method']
            : 'bank_transfer';

        $file = $_FILES['proof_file'] ?? [];
        $stored = $this->storageService->storePaymentProof($orderId, $file);
        if (!$stored['ok']) {
            Flash::set('error', $stored['message']);
            redirect('/orders/' . $orderNumber . '/pay');
        }

        $txModel = new PaymentTransaction();
        $existingTx = Database::query(
            "SELECT * FROM payment_transactions WHERE order_id = :oid AND status IN ('pending', 'rejected', 'submitted') ORDER BY id DESC LIMIT 1",
            ['oid' => $orderId]
        )->fetch();

        Database::beginTransaction();
        try {
            if (is_array($existingTx)) {
                $txId = (int) $existingTx['id'];
                $txModel->update($txId, [
                    'payment_method' => $paymentMethod,
                    'payment_channel' => $paymentChannel !== '' ? $paymentChannel : $existingTx['payment_channel'],
                    'status' => 'submitted',
                    'paid_at' => date('Y-m-d H:i:s'),
                ]);
            } else {
                $txId = $txModel->create([
                    'order_id' => $orderId,
                    'user_id' => $userId,
                    'transaction_code' => 'TRX-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3))),
                    'payment_method' => $paymentMethod,
                    'payment_channel' => $paymentChannel !== '' ? $paymentChannel : null,
                    'amount' => $order['total_amount'],
                    'currency' => 'IDR',
                    'status' => 'submitted',
                    'paid_at' => date('Y-m-d H:i:s'),
                ]);
            }

            (new PaymentProof())->create([
                'payment_transaction_id' => $txId,
                'order_id' => $orderId,
                'uploaded_by_user_id' => $userId,
                'storage_driver' => $stored['driver'],
                'object_path' => $stored['object_path'],
                'public_url' => null,
                'original_filename' => $stored['original_filename'],
                'mime_type' => $stored['mime_type'],
                'file_size_bytes' => $stored['file_size_bytes'],
                'verification_status' => 'pending',
            ]);

            $this->orderModel->update($orderId, [
                'status' => 'awaiting_verification',
            ]);

            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }

        Flash::set('success', 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi manual admin.');
        redirect('/orders/' . $orderNumber . '/pay');
    }

    /**
     * Proxy aman untuk pelanggan melihat bukti pembayarannya sendiri.
     *
     * @param array<string, string> $params
     */
    public function viewOwnProof(array $params): void
    {
        $userId = (int) ($_SESSION['auth_user_id'] ?? 0);
        $proofId = (int) ($params['id'] ?? 0);
        $proof = (new PaymentProof())->find($proofId);

        if ($proof === null || (int) $proof['uploaded_by_user_id'] !== $userId) {
            http_response_code(403);
            exit('Forbidden');
        }

        $bytes = $this->storageService->readPaymentProofBytes((string) $proof['storage_driver'], (string) $proof['object_path']);
        if ($bytes === null) {
            http_response_code(404);
            exit('Not Found');
        }

        header('Content-Type: ' . (string) $proof['mime_type']);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=300');
        echo $bytes;
    }

    /**
     * @return array<string, mixed>
     */
    private function requireOwnedOrder(string $orderNumber): array
    {
        $userId = (int) ($_SESSION['auth_user_id'] ?? 0);
        $order = $this->orderModel->findByOrderNumber($orderNumber);

        if ($order === null || (int) $order['user_id'] !== $userId) {
            http_response_code(403);
            Flash::set('error', 'Pesanan tidak ditemukan atau bukan milik Anda.');
            redirect('/dashboard/orders');
        }

        return $order;
    }
}
