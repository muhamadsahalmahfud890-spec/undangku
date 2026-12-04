<?php

declare(strict_types=1);

namespace Services;

use Core\Database;
use Models\Invitation;
use Models\Order;
use Models\OrderItem;
use Models\Package;
use Models\PackageFeature;
use Models\PaymentTransaction;
use Models\Template;

/**
 * Layanan checkout pesanan manual (mata uang IDR, batas 1x24 jam, snapshot harga & fasilitas).
 */
final class CheckoutService
{
    private Order $orderModel;
    private OrderItem $orderItemModel;
    private PaymentTransaction $txModel;
    private Invitation $invitationModel;
    private VoucherService $voucherService;

    public function __construct()
    {
        $this->orderModel = new Order();
        $this->orderItemModel = new OrderItem();
        $this->txModel = new PaymentTransaction();
        $this->invitationModel = new Invitation();
        $this->voucherService = new VoucherService();
    }

    /**
     * @param array<string, mixed> $template
     * @param array<string, mixed> $package
     * @return array{subtotal: float, discount: float, total: float, voucher_result: array<string, mixed>}
     */
    public function calculatePricing(array $template, array $package, string $voucherCode = ''): array
    {
        $tplPrice = (float) ($template['base_price'] ?? 0);
        $pkgPrice = $package['discount_price'] !== null
            ? (float) $package['discount_price']
            : (float) ($package['price'] ?? 0);

        $subtotal = round(max(0.0, $tplPrice + $pkgPrice), 2);
        $voucherResult = $this->voucherService->evaluate($voucherCode, $subtotal);

        return [
            'subtotal' => $subtotal,
            'discount' => (float) $voucherResult['discount'],
            'total' => (float) $voucherResult['total'],
            'voucher_result' => $voucherResult,
        ];
    }

    /**
     * @param array<string, mixed> $invitation
     * @return array{ok: bool, message: string, order_number?: string}
     */
    public function createOrder(
        array $invitation,
        int $userId,
        string $paymentMethod,
        string $voucherCode = '',
        string $notes = ''
    ): array {
        if ($invitation['order_id'] !== null) {
            $existingOrder = $this->orderModel->find((int) $invitation['order_id']);
            if ($existingOrder !== null) {
                return ['ok' => true, 'message' => 'Pesanan sudah ada.', 'order_number' => (string) $existingOrder['order_number']];
            }
        }

        $template = (new Template())->find((int) $invitation['template_id']);
        if ($template === null || ($template['status'] ?? '') !== 'active') {
            return ['ok' => false, 'message' => 'Template pada undangan ini tidak aktif dan tidak dapat dipesan.'];
        }

        $packageId = (int) ($invitation['package_id'] ?? 0);
        $package = $packageId > 0 ? (new Package())->find($packageId) : null;
        if ($package === null || ($package['status'] ?? '') !== 'active') {
            return ['ok' => false, 'message' => 'Silakan pilih paket aktif terlebih dahulu sebelum checkout.'];
        }

        if (!in_array($paymentMethod, ['bank_transfer', 'qris'], true)) {
            return ['ok' => false, 'message' => 'Metode pembayaran harus Transfer Bank atau QRIS.'];
        }

        $pricing = $this->calculatePricing($template, $package, $voucherCode);
        if ($voucherCode !== '' && empty($pricing['voucher_result']['ok'])) {
            return ['ok' => false, 'message' => (string) $pricing['voucher_result']['message']];
        }

        $voucher = $pricing['voucher_result']['voucher'] ?? null;
        $features = (new PackageFeature())->findAll(['package_id' => $packageId], 'sort_order ASC', 100);
        $featuresSnapshot = array_map(static fn (array $f): array => [
            'feature_key' => $f['feature_key'],
            'label_id' => $f['label_id'],
            'label_en' => $f['label_en'],
            'feature_value' => $f['feature_value'],
            'is_included' => (int) $f['is_included'],
        ], $features);

        $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $txCode = 'TRX-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $expiresAt = date('Y-m-d H:i:s', time() + 86400); // 1x24 jam

        Database::beginTransaction();
        try {
            if ($voucher !== null) {
                $stmt = Database::query(
                    'UPDATE vouchers
                     SET used_count = used_count + 1
                     WHERE id = :id
                       AND is_active = 1
                       AND deleted_at IS NULL
                       AND (usage_limit IS NULL OR used_count < usage_limit)',
                    ['id' => (int) $voucher['id']]
                );
                if ($stmt->rowCount() === 0) {
                    Database::rollBack();
                    return ['ok' => false, 'message' => 'Kuota voucher sudah habis.'];
                }
            }

            $orderId = $this->orderModel->create([
                'order_number' => $orderNumber,
                'order_type' => 'initial',
                'user_id' => $userId,
                'package_id' => $packageId,
                'template_id' => (int) $template['id'],
                'renewal_invitation_id' => null,
                'voucher_id' => $voucher !== null ? (int) $voucher['id'] : null,
                'voucher_code_snapshot' => $voucher !== null ? (string) $voucher['code'] : null,
                'subtotal_amount' => number_format($pricing['subtotal'], 2, '.', ''),
                'discount_amount' => number_format($pricing['discount'], 2, '.', ''),
                'total_amount' => number_format($pricing['total'], 2, '.', ''),
                'currency' => 'IDR',
                'status' => 'pending_payment',
                'notes' => $notes !== '' ? $notes : null,
                'expires_at' => $expiresAt,
            ]);

            $this->orderItemModel->create([
                'order_id' => $orderId,
                'item_type' => 'package',
                'package_id' => $packageId,
                'template_id' => (int) $template['id'],
                'item_name_snapshot' => (string) $package['name_id'],
                'template_name_snapshot' => (string) $template['name_id'],
                'unit_price_snapshot' => number_format($pricing['subtotal'], 2, '.', ''),
                'quantity' => 1,
                'total_price_snapshot' => number_format($pricing['subtotal'], 2, '.', ''),
                'duration_days_snapshot' => $package['duration_days'],
                'features_snapshot_json' => (string) json_encode([
                    'template_base_price' => (float) ($template['base_price'] ?? 0),
                    'package_price' => (float) ($package['discount_price'] ?? $package['price'] ?? 0),
                    'max_invitations' => (int) ($package['max_invitations'] ?? 1),
                    'max_photos' => (int) ($package['max_photos'] ?? 5),
                    'features' => $featuresSnapshot,
                ], JSON_UNESCAPED_UNICODE),
            ]);

            $this->txModel->create([
                'order_id' => $orderId,
                'user_id' => $userId,
                'transaction_code' => $txCode,
                'payment_method' => $paymentMethod,
                'amount' => number_format($pricing['total'], 2, '.', ''),
                'currency' => 'IDR',
                'status' => 'pending',
            ]);

            $this->invitationModel->update((int) $invitation['id'], [
                'order_id' => $orderId,
            ]);

            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }

        return ['ok' => true, 'message' => 'Pesanan berhasil dibuat.', 'order_number' => $orderNumber];
    }

    /**
     * Membuat pesanan perpanjangan masa aktif undangan (order_type = 'renewal').
     *
     * @param array<string, mixed> $invitation
     * @return array{ok: bool, message: string, order_number?: string}
     */
    public function createRenewalOrder(
        array $invitation,
        int $userId,
        int $packageId,
        string $paymentMethod
    ): array {
        $package = (new Package())->find($packageId);
        if ($package === null || ($package['status'] ?? '') !== 'active') {
            return ['ok' => false, 'message' => 'Paket perpanjangan tidak valid atau tidak aktif.'];
        }

        if (!in_array($paymentMethod, ['bank_transfer', 'qris'], true)) {
            return ['ok' => false, 'message' => 'Metode pembayaran harus Transfer Bank atau QRIS.'];
        }

        $pkgPrice = $package['discount_price'] !== null
            ? (float) $package['discount_price']
            : (float) ($package['price'] ?? 0);
        $total = round(max(0.0, $pkgPrice), 2);

        $orderNumber = 'REN-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $txCode = 'TRX-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $expiresAt = date('Y-m-d H:i:s', time() + 86400);

        Database::beginTransaction();
        try {
            $orderId = $this->orderModel->create([
                'order_number' => $orderNumber,
                'order_type' => 'renewal',
                'user_id' => $userId,
                'package_id' => $packageId,
                'template_id' => (int) $invitation['template_id'],
                'renewal_invitation_id' => (int) $invitation['id'],
                'subtotal_amount' => number_format($total, 2, '.', ''),
                'discount_amount' => '0.00',
                'total_amount' => number_format($total, 2, '.', ''),
                'currency' => 'IDR',
                'status' => 'pending_payment',
                'notes' => 'Perpanjangan masa aktif undangan /' . $invitation['slug'],
                'expires_at' => $expiresAt,
            ]);

            $this->orderItemModel->create([
                'order_id' => $orderId,
                'item_type' => 'package',
                'package_id' => $packageId,
                'template_id' => (int) $invitation['template_id'],
                'item_name_snapshot' => 'Perpanjangan: ' . (string) $package['name_id'],
                'template_name_snapshot' => null,
                'unit_price_snapshot' => number_format($total, 2, '.', ''),
                'quantity' => 1,
                'total_price_snapshot' => number_format($total, 2, '.', ''),
                'duration_days_snapshot' => $package['duration_days'],
                'features_snapshot_json' => (string) json_encode(['renewal' => true], JSON_UNESCAPED_UNICODE),
            ]);

            $this->txModel->create([
                'order_id' => $orderId,
                'user_id' => $userId,
                'transaction_code' => $txCode,
                'payment_method' => $paymentMethod,
                'amount' => number_format($total, 2, '.', ''),
                'currency' => 'IDR',
                'status' => 'pending',
            ]);

            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }

        return ['ok' => true, 'message' => 'Pesanan perpanjangan dibuat.', 'order_number' => $orderNumber];
    }
}
