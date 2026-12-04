<?php

declare(strict_types=1);

namespace Services;

use Core\Database;
use Models\Invitation;
use Models\Notification;
use Models\Order;
use Models\OrderItem;
use Models\PaymentProof;
use Models\PaymentTransaction;
use Models\User;

/**
 * Layanan verifikasi pembayaran manual admin & kedaluwarsa pesanan 1x24 jam.
 * Mengirim email dan notifikasi dashboard kepada pelanggan saat pembayaran disetujui atau ditolak.
 */
final class PaymentVerificationService
{
    private Order $orderModel;
    private PaymentTransaction $txModel;
    private PaymentProof $proofModel;
    private Notification $notifModel;
    private MailService $mail;
    private AuditService $audit;

    public function __construct()
    {
        $this->orderModel = new Order();
        $this->txModel = new PaymentTransaction();
        $this->proofModel = new PaymentProof();
        $this->notifModel = new Notification();
        $this->mail = new MailService();
        $this->audit = new AuditService();
    }

    /**
     * Jika pesanan pending_payment melewati batas 1x24 jam, ubah menjadi expired permanen.
     *
     * @param array<string, mixed> $order
     * @return array<string, mixed>
     */
    public function syncExpiration(array $order): array
    {
        if (($order['status'] ?? '') !== 'pending_payment' || empty($order['expires_at'])) {
            return $order;
        }

        $expTs = strtotime((string) $order['expires_at']);
        if ($expTs === false || $expTs > time()) {
            return $order;
        }

        $orderId = (int) $order['id'];
        Database::beginTransaction();
        try {
            $this->orderModel->update($orderId, ['status' => 'expired']);
            Database::query(
                "UPDATE payment_transactions SET status = 'failed' WHERE order_id = :oid AND status = 'pending'",
                ['oid' => $orderId]
            );
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }

        return $this->orderModel->find($orderId) ?? $order;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function approve(int $txId, int $adminId, string $note = ''): array
    {
        $tx = $this->txModel->find($txId);
        if ($tx === null) {
            return ['ok' => false, 'message' => 'Transaksi tidak ditemukan.'];
        }

        $order = $this->orderModel->find((int) $tx['order_id']);
        if ($order === null) {
            return ['ok' => false, 'message' => 'Pesanan tidak ditemukan.'];
        }

        $order = $this->syncExpiration($order);
        if (($order['status'] ?? '') === 'expired') {
            return ['ok' => false, 'message' => 'Pesanan sudah kedaluwarsa (expired) dan tidak dapat diaktifkan kembali.'];
        }

        if (($order['status'] ?? '') === 'paid') {
            return ['ok' => false, 'message' => 'Pembayaran pesanan ini sudah disetujui sebelumnya.'];
        }

        $orderId = (int) $order['id'];
        $userId = (int) $order['user_id'];
        $now = date('Y-m-d H:i:s');

        Database::beginTransaction();
        try {
            $this->txModel->update($txId, [
                'status' => 'verified',
                'paid_at' => $tx['paid_at'] ?? $now,
                'verified_at' => $now,
                'verified_by_admin_id' => $adminId,
                'admin_note' => $note !== '' ? $note : null,
            ]);

            Database::query(
                "UPDATE payment_proofs
                 SET verification_status = 'approved',
                     reviewed_by_admin_id = :aid,
                     reviewed_at = :now
                 WHERE payment_transaction_id = :tx_id AND verification_status = 'pending'",
                ['aid' => $adminId, 'now' => $now, 'tx_id' => $txId]
            );

            $this->orderModel->update($orderId, [
                'status' => 'paid',
                'paid_at' => $now,
                'verified_by_admin_id' => $adminId,
            ]);

            // Terbitkan atau perpanjang undangan yang terhubung dengan pesanan ini
            $isRenewal = ($order['order_type'] ?? 'initial') === 'renewal';
            $item = (new OrderItem())->findOneBy('order_id', $orderId);
            $durationDays = isset($item['duration_days_snapshot']) && $item['duration_days_snapshot'] !== null
                ? (int) $item['duration_days_snapshot']
                : null;

            $invModel = new Invitation();
            $inv = $isRenewal && !empty($order['renewal_invitation_id'])
                ? $invModel->find((int) $order['renewal_invitation_id'])
                : $invModel->findOneBy('order_id', $orderId);

            if ($inv !== null) {
                if ($isRenewal) {
                    $addDays = ($durationDays !== null && $durationDays > 0) ? $durationDays : 30;
                    $oldExpTs = !empty($inv['expires_at']) ? strtotime((string) $inv['expires_at']) : false;
                    $baseTs = ($oldExpTs !== false && $oldExpTs > time()) ? $oldExpTs : time();
                    $invExpiresAt = date('Y-m-d H:i:s', $baseTs + ($addDays * 86400));

                    $invModel->update((int) $inv['id'], [
                        'status' => 'published',
                        'published_at' => $inv['published_at'] ?? $now,
                        'expires_at' => $invExpiresAt,
                    ]);
                } else {
                    $invExpiresAt = $durationDays !== null && $durationDays > 0
                        ? date('Y-m-d H:i:s', time() + ($durationDays * 86400))
                        : null;

                    $invModel->update((int) $inv['id'], [
                        'status' => 'published',
                        'published_at' => $now,
                        'expires_at' => $invExpiresAt,
                    ]);
                }
            }

            // Notifikasi & email hanya dikirim untuk pembayaran awal (bukan perpanjangan)
            if (!$isRenewal) {
                $this->notifModel->create([
                    'user_id' => $userId,
                    'channel' => 'in_app',
                    'type' => 'payment_approved',
                    'title' => 'Pembayaran Disetujui (' . $order['order_number'] . ')',
                    'message' => 'Pembayaran Anda telah diverifikasi dan undangan digital Anda kini telah diterbitkan.',
                    'action_url' => '/dashboard/transactions',
                    'is_read' => 0,
                ]);
            }

            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }

        if (($order['order_type'] ?? 'initial') !== 'renewal') {
            $user = (new User())->find($userId);
            if ($user !== null) {
                $subject = '[' . config('app.name', 'UndangKu') . '] Pembayaran Disetujui — ' . $order['order_number'];
                $body = '<p>Halo ' . e((string) $user['full_name']) . ',</p>'
                    . '<p>Pembayaran untuk pesanan <strong>' . e((string) $order['order_number']) . '</strong> sebesar <strong>IDR '
                    . e(number_format((float) $order['total_amount'], 0, ',', '.')) . '</strong> telah disetujui.</p>'
                    . '<p>Undangan digital Anda kini berstatus <strong>Published</strong>.</p>';
                $this->mail->send((string) $user['email'], $subject, $body);
            }
        }

        $this->audit->log('admin', $adminId, 'payment_approved', 'payment_transactions', $txId, null, [
            'order_id' => $orderId,
            'order_number' => $order['order_number'],
        ]);

        return ['ok' => true, 'message' => 'Pembayaran disetujui dan undangan berhasil diterbitkan.'];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function reject(int $txId, int $adminId, string $reason): array
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            return ['ok' => false, 'message' => 'Alasan penolakan pembayaran wajib diisi.'];
        }

        $tx = $this->txModel->find($txId);
        if ($tx === null) {
            return ['ok' => false, 'message' => 'Transaksi tidak ditemukan.'];
        }

        $order = $this->orderModel->find((int) $tx['order_id']);
        if ($order === null) {
            return ['ok' => false, 'message' => 'Pesanan tidak ditemukan.'];
        }

        if (($order['status'] ?? '') === 'paid' || ($order['status'] ?? '') === 'expired') {
            return ['ok' => false, 'message' => 'Pesanan berstatus ' . $order['status'] . ' tidak dapat ditolak.'];
        }

        $orderId = (int) $order['id'];
        $userId = (int) $order['user_id'];
        $now = date('Y-m-d H:i:s');
        $isPastDeadline = !empty($order['expires_at']) && strtotime((string) $order['expires_at']) <= time();
        $nextOrderStatus = $isPastDeadline ? 'expired' : 'pending_payment';

        Database::beginTransaction();
        try {
            $this->txModel->update($txId, [
                'status' => 'rejected',
                'verified_at' => $now,
                'verified_by_admin_id' => $adminId,
                'admin_note' => $cleanReason,
            ]);

            Database::query(
                "UPDATE payment_proofs
                 SET verification_status = 'rejected',
                     rejection_reason = :reason,
                     reviewed_by_admin_id = :aid,
                     reviewed_at = :now
                 WHERE payment_transaction_id = :tx_id AND verification_status = 'pending'",
                ['reason' => $cleanReason, 'aid' => $adminId, 'now' => $now, 'tx_id' => $txId]
            );

            $this->orderModel->update($orderId, [
                'status' => $nextOrderStatus,
                'verified_by_admin_id' => $adminId,
            ]);

            $this->notifModel->create([
                'user_id' => $userId,
                'channel' => 'in_app',
                'type' => 'payment_rejected',
                'title' => 'Pembayaran Ditolak (' . $order['order_number'] . ')',
                'message' => 'Bukti pembayaran ditolak: ' . $cleanReason,
                'action_url' => '/orders/' . $order['order_number'] . '/pay',
                'is_read' => 0,
            ]);

            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }

        $user = (new User())->find($userId);
        if ($user !== null) {
            $subject = '[' . config('app.name', 'UndangKu') . '] Pembayaran Ditolak — ' . $order['order_number'];
            $body = '<p>Halo ' . e((string) $user['full_name']) . ',</p>'
                . '<p>Bukti pembayaran untuk pesanan <strong>' . e((string) $order['order_number']) . '</strong> ditolak dengan alasan:</p>'
                . '<p><em>' . e($cleanReason) . '</em></p>'
                . '<p>' . ($isPastDeadline
                    ? 'Pesanan telah melewati batas waktu dan berstatus kedaluwarsa.'
                    : 'Silakan unggah ulang bukti pembayaran yang valid sebelum batas waktu berakhir.') . '</p>';
            $this->mail->send((string) $user['email'], $subject, $body);
        }

        $this->audit->log('admin', $adminId, 'payment_rejected', 'payment_transactions', $txId, null, [
            'order_id' => $orderId,
            'reason' => $cleanReason,
        ]);

        return ['ok' => true, 'message' => 'Pembayaran ditolak dan notifikasi telah dikirim ke pelanggan.'];
    }
}
