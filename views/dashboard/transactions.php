<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'transactions'; require __DIR__ . '/_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1><?= current_lang() === 'en' ? 'Transaction History' : 'Riwayat Transaksi' ?></h1>
            </div>

            <?php if (!empty($notifications)): ?>
                <div class="panel">
                    <h2>Notifikasi Pembayaran Terbaru</h2>
                    <div class="stack-list">
                        <?php foreach ($notifications as $n): ?>
                            <div class="sub-card">
                                <strong><?= e($n['title']) ?></strong>
                                <p style="margin: 0.25rem 0 0; color: var(--text-muted);"><?= e($n['message']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="panel">
                <?php if (empty($transactions)): ?>
                    <p class="auth-sub">Belum ada transaksi pembayaran.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Kode Transaksi</th>
                                    <th>No. Pesanan</th>
                                    <th>Metode</th>
                                    <th>Nominal</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $tx): ?>
                                    <tr>
                                        <td><code><?= e($tx['transaction_code']) ?></code></td>
                                        <td><strong><?= e($tx['order_number']) ?></strong></td>
                                        <td><?= e($tx['payment_method']) ?></td>
                                        <td><?= e($tx['currency']) ?> <?= e(number_format((float) $tx['amount'], 0, ',', '.')) ?></td>
                                        <td>
                                            <span class="badge-status <?= $tx['status'] === 'verified' ? 'badge-active' : ($tx['status'] === 'rejected' || $tx['status'] === 'failed' ? 'badge-danger' : '') ?>">
                                                <?= e($tx['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="<?= e(url('/orders/' . $tx['order_number'] . '/pay')) ?>" class="btn btn-outline btn-sm">Detail</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
