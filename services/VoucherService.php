<?php

declare(strict_types=1);

namespace Services;

use Models\Voucher;

/**
 * Layanan validasi dan perhitungan diskon voucher (nominal tetap atau persentase).
 */
final class VoucherService
{
    private Voucher $voucherModel;

    public function __construct()
    {
        $this->voucherModel = new Voucher();
    }

    /**
     * @return array{ok: bool, message: string, voucher: ?array<string, mixed>, discount: float, total: float}
     */
    public function evaluate(string $code, float $subtotal): array
    {
        $cleanCode = strtoupper(trim($code));
        if ($cleanCode === '') {
            return [
                'ok' => true,
                'message' => '',
                'voucher' => null,
                'discount' => 0.0,
                'total' => max(0.0, $subtotal),
            ];
        }

        $voucher = $this->voucherModel->findActiveByCode($cleanCode);
        if ($voucher === null) {
            return [
                'ok' => false,
                'message' => 'Kode voucher tidak valid, sudah kedaluwarsa, atau kuota penggunaan habis.',
                'voucher' => null,
                'discount' => 0.0,
                'total' => max(0.0, $subtotal),
            ];
        }

        $minOrder = (float) ($voucher['min_order_amount'] ?? 0);
        if ($subtotal < $minOrder) {
            return [
                'ok' => false,
                'message' => 'Minimal transaksi untuk voucher ini adalah IDR ' . number_format($minOrder, 0, ',', '.'),
                'voucher' => null,
                'discount' => 0.0,
                'total' => max(0.0, $subtotal),
            ];
        }

        $discountVal = (float) ($voucher['discount_value'] ?? 0);
        if (($voucher['discount_type'] ?? 'fixed') === 'percentage') {
            $discount = round($subtotal * ($discountVal / 100.0), 2);
            if ($voucher['max_discount_amount'] !== null) {
                $discount = min($discount, (float) $voucher['max_discount_amount']);
            }
        } else {
            $discount = $discountVal;
        }

        $discount = max(0.0, min($subtotal, $discount));
        $total = max(0.0, round($subtotal - $discount, 2));

        return [
            'ok' => true,
            'message' => 'Voucher berhasil diterapkan.',
            'voucher' => $voucher,
            'discount' => $discount,
            'total' => $total,
        ];
    }
}
