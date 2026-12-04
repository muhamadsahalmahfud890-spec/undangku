<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'orders'; require __DIR__ . '/../_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1>Detail Pesanan: <?= e($order['order_number']) ?></h1>
                <a href="<?= e(url('/admin/orders')) ?>" class="btn btn-outline">&larr; Kembali</a>
            </div>

            <div class="grid-2">
                <div class="panel">
                    <h2>Informasi Pesanan</h2>
                    <div class="sub-card">
                        <div><strong>Pelanggan:</strong> <?= e($customer['full_name'] ?? '-') ?> (<?= e($customer['email'] ?? '-') ?>)</div>
                        <div><strong>Subtotal:</strong> IDR <?= e(number_format((float) $order['subtotal_amount'], 0, ',', '.')) ?></div>
                        <div><strong>Diskon:</strong> IDR <?= e(number_format((float) $order['discount_amount'], 0, ',', '.')) ?> <?= !empty($order['voucher_code_snapshot']) ? '(' . e($order['voucher_code_snapshot']) . ')' : '' ?></div>
                        <div><strong>Total Bayar:</strong> IDR <?= e(number_format((float) $order['total_amount'], 0, ',', '.')) ?></div>
                        <div><strong>Status:</strong> <span class="badge-status"><?= e($order['status']) ?></span></div>
                        <div><strong>Batas Bayar:</strong> <?= e($order['expires_at'] ?? '-') ?></div>
                    </div>

                    <h3 style="margin-top: 1.25rem;">Snapshot Item Pesanan</h3>
                    <?php foreach ($items as $it): ?>
                        <div class="sub-card">
                            <div><strong>Paket:</strong> <?= e($it['item_name_snapshot']) ?></div>
                            <div><strong>Template:</strong> <?= e($it['template_name_snapshot'] ?? '-') ?></div>
                            <div><strong>Durasi Snapshot:</strong> <?= $it['duration_days_snapshot'] !== null ? (int) $it['duration_days_snapshot'] . ' Hari' : 'Fleksibel' ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="panel">
                    <h2>Pemeriksaan Bukti &amp; Verifikasi</h2>
                    <?php if (empty($proofs)): ?>
                        <p class="auth-sub">Belum ada bukti pembayaran diunggah pelanggan.</p>
                    <?php else: ?>
                        <div class="stack-list">
                            <?php foreach ($proofs as $pf): ?>
                                <div class="sub-card">
                                    <div><strong><?= e($pf['original_filename']) ?></strong> (<?= e($pf['storage_driver']) ?>)</div>
                                    <div>Status Bukti: <span class="badge-status"><?= e($pf['verification_status']) ?></span></div>
                                    <div style="margin: 0.6rem 0;">
                                        <a href="<?= e(url('/admin/payment-proofs/' . (int) $pf['id'])) ?>" target="_blank" class="btn btn-outline btn-sm">Buka Bukti Privat</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php foreach ($transactions as $tx): ?>
                        <div class="sub-card" style="margin-top: 1rem;">
                            <div><strong>Transaksi:</strong> <code><?= e($tx['transaction_code']) ?></code></div>
                            <div><strong>Metode:</strong> <?= e($tx['payment_method']) ?> | <strong>Status:</strong> <?= e($tx['status']) ?></div>

                            <?php if (!in_array($order['status'], ['paid', 'expired'], true)): ?>
                                <div style="display: flex; flex-direction: column; gap: 0.65rem; margin-top: 0.85rem;">
                                    <form method="post" action="<?= e(url('/admin/payments/' . (int) $tx['id'] . '/approve')) ?>">
                                        <?= csrf_field() ?>
                                        <input class="form-control" type="text" name="admin_note" placeholder="Catatan persetujuan (opsional)" style="margin-bottom: 0.4rem;">
                                        <button type="submit" class="btn btn-primary btn-sm">Setujui Pembayaran &amp; Terbitkan Undangan</button>
                                    </form>

                                    <form method="post" action="<?= e(url('/admin/payments/' . (int) $tx['id'] . '/reject')) ?>">
                                        <?= csrf_field() ?>
                                        <input class="form-control" type="text" name="rejection_reason" placeholder="Alasan penolakan (wajib)" required style="margin-bottom: 0.4rem;">
                                        <button type="submit" class="btn btn-outline btn-sm">Tolak Pembayaran</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>
