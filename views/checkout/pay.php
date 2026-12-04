<?php
$status = (string) ($order['status'] ?? 'pending_payment');
$isExpired = $status === 'expired';
$isPaid = $status === 'paid';
?>
<section class="dash-section">
    <div class="container">
        <div class="dash-header" style="margin-bottom: 1.5rem;">
            <div>
                <a href="<?= e(url('/dashboard/orders')) ?>" class="auth-sub">&larr; Riwayat Pesanan</a>
                <h1 style="margin-top: 0.25rem;">Pembayaran Pesanan <?= e($order['order_number']) ?></h1>
            </div>
            <span class="badge-status <?= $isPaid ? 'badge-active' : ($isExpired ? 'badge-danger' : '') ?>">
                Status: <?= e($status) ?>
            </span>
        </div>

        <?php if ($isExpired): ?>
            <div class="alert alert-error" style="margin-bottom: 1.25rem;">
                Pesanan ini telah melewati batas waktu pembayaran 1x24 jam (<strong>Expired</strong>) dan tidak dapat diaktifkan kembali.
            </div>
        <?php elseif ($isPaid): ?>
            <div class="alert alert-success" style="margin-bottom: 1.25rem;">
                Pembayaran Anda telah diverifikasi. Undangan digital Anda telah diterbitkan!
            </div>
        <?php elseif (!empty($order['expires_at'])): ?>
            <div class="alert alert-warning" style="margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                <span>Selesaikan pembayaran dan unggah bukti sebelum batas waktu berakhir:</span>
                <strong id="paymentCountdown" data-expires="<?= e(str_replace(' ', 'T', (string) $order['expires_at'])) ?>">Menghitung...</strong>
            </div>
        <?php endif; ?>

        <div class="grid-2">
            <div class="panel">
                <h2>Instruksi Pembayaran Manual</h2>
                <div class="sub-card" style="margin-bottom: 1rem;">
                    <div><strong>Total Tagihan:</strong> IDR <?= e(number_format((float) $order['total_amount'], 0, ',', '.')) ?></div>
                    <div><strong>Kode Transaksi:</strong> <?= e($latestTx['transaction_code'] ?? '-') ?></div>
                    <div><strong>Status Transaksi:</strong> <?= e($latestTx['status'] ?? '-') ?></div>
                </div>

                <?php if (empty($channels)): ?>
                    <p class="auth-sub">Saluran pembayaran belum dikonfigurasi oleh admin.</p>
                <?php else: ?>
                    <div class="stack-list">
                        <?php foreach ($channels as $ch): ?>
                            <div class="sub-card">
                                <div class="badge-status" style="margin-bottom: 0.35rem;">
                                    <?= $ch['channel_type'] === 'qris' ? 'QRIS' : 'Transfer Bank' ?>
                                </div>
                                <div><strong><?= e($ch['name']) ?></strong></div>
                                <?php if (!empty($ch['account_number'])): ?>
                                    <div>No. Rekening: <code><?= e($ch['account_number']) ?></code></div>
                                <?php endif; ?>
                                <?php if (!empty($ch['account_holder_name'])): ?>
                                    <div>Atas Nama: <?= e($ch['account_holder_name']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($ch['qris_image_path'])): ?>
                                    <div style="margin-top: 0.5rem;">
                                        <img src="<?= e(url($ch['qris_image_path'])) ?>" alt="QRIS" style="max-width: 220px; border-radius: 8px; border: 1px solid var(--border);">
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($ch['instructions'])): ?>
                                    <p class="auth-sub" style="margin: 0.4rem 0 0;"><?= e($ch['instructions']) ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="panel">
                <h2>Upload Bukti Pembayaran</h2>
                <?php if (empty($gcsConfigured)): ?>
                    <div class="alert alert-info" style="margin-bottom: 1rem; font-size: 0.84rem;">
                        Penyimpanan menggunakan <strong>Adapter Lokal Development</strong> (belum production-ready). Konfigurasikan Google Cloud Storage di <code>.env</code> untuk produksi.
                    </div>
                <?php endif; ?>

                <?php if (!$isExpired && !$isPaid): ?>
                    <form method="post" action="<?= e(url('/orders/' . $order['order_number'] . '/proof')) ?>" enctype="multipart/form-data">
                        <?= csrf_field() ?>

                        <div class="form-group">
                            <label class="form-label" for="payment_method">Metode yang Digunakan</label>
                            <select class="form-control" id="payment_method" name="payment_method">
                                <option value="bank_transfer" <?= ($latestTx['payment_method'] ?? '') === 'bank_transfer' ? 'selected' : '' ?>>Transfer Bank</option>
                                <option value="qris" <?= ($latestTx['payment_method'] ?? '') === 'qris' ? 'selected' : '' ?>>QRIS</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="payment_channel">Nama Bank / E-Wallet / QRIS</label>
                            <input class="form-control" type="text" id="payment_channel" name="payment_channel" placeholder="Contoh: Transfer Bank / QRIS">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="proof_file">Bukti Pembayaran (JPG, JPEG, PNG, WebP • Maks 2 MB)</label>
                            <input class="form-control" type="file" id="proof_file" name="proof_file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">Unggah Bukti Pembayaran</button>
                    </form>
                <?php endif; ?>

                <?php if (!empty($proofs)): ?>
                    <h3 style="margin-top: 1.5rem;">Riwayat Bukti Diunggah</h3>
                    <div class="stack-list">
                        <?php foreach ($proofs as $pf): ?>
                            <div class="sub-card">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <strong><?= e($pf['original_filename']) ?></strong>
                                    <span class="badge-status <?= $pf['verification_status'] === 'approved' ? 'badge-active' : ($pf['verification_status'] === 'rejected' ? 'badge-danger' : '') ?>">
                                        <?= e($pf['verification_status']) ?>
                                    </span>
                                </div>
                                <div class="auth-sub" style="margin: 0.25rem 0;">
                                    Storage: <?= e($pf['storage_driver']) ?> • <?= e($pf['created_at']) ?>
                                </div>
                                <?php if (!empty($pf['rejection_reason'])): ?>
                                    <div class="alert alert-error" style="margin: 0.4rem 0; padding: 0.45rem 0.65rem;">
                                        Alasan ditolak: <?= e($pf['rejection_reason']) ?>
                                    </div>
                                <?php endif; ?>
                                <a href="<?= e(url('/payment-proofs/' . (int) $pf['id'])) ?>" target="_blank" class="btn btn-outline btn-sm">Lihat Bukti</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<script>
(function () {
    const el = document.getElementById('paymentCountdown');
    if (!el) return;
    const target = new Date(el.getAttribute('data-expires')).getTime();
    function update() {
        const diff = target - Date.now();
        if (diff <= 0) {
            el.textContent = '00:00:00 (Waktu Habis)';
            return;
        }
        const h = Math.floor(diff / 3600000);
        const m = Math.floor((diff % 3600000) / 60000);
        const s = Math.floor((diff % 60000) / 1000);
        el.textContent = `${String(h).padStart(2, '0')}j ${String(m).padStart(2, '0')}m ${String(s).padStart(2, '0')}d`;
    }
    update();
    setInterval(update, 1000);
})();
</script>
