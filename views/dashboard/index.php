<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'index'; require __DIR__ . '/_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1><?= current_lang() === 'en' ? 'Customer Dashboard' : 'Dashboard Pelanggan' ?></h1>
                <span class="badge-status badge-active">
                    <?= current_lang() === 'en' ? 'Verified Account' : 'Akun Terverifikasi' ?>
                </span>
            </div>

            <div class="stats-row">
                <div class="stat-card">
                    <div class="stat-label"><?= current_lang() === 'en' ? 'Total Orders' : 'Total Pesanan' ?></div>
                    <div class="stat-num"><?= (int) ($stats['orders'] ?? 0) ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label"><?= current_lang() === 'en' ? 'Invitations' : 'Undangan Digital' ?></div>
                    <div class="stat-num"><?= (int) ($stats['invitations'] ?? 0) ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label"><?= current_lang() === 'en' ? 'Favorites' : 'Template Favorit' ?></div>
                    <div class="stat-num"><?= (int) ($stats['favorites'] ?? 0) ?></div>
                </div>
            </div>

            <div class="panel">
                <h2><?= current_lang() === 'en' ? 'Recent Orders' : 'Pesanan Terbaru' ?></h2>
                <?php if (empty($recentOrders)): ?>
                    <p class="auth-sub"><?= current_lang() === 'en' ? 'No orders yet.' : 'Belum ada riwayat pesanan.' ?></p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No. Pesanan</th>
                                    <th>Paket</th>
                                    <th>Tema</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $order): ?>
                                    <tr>
                                        <td><strong><?= e($order['order_number']) ?></strong></td>
                                        <td><?= e($order['package_name_id'] ?? '-') ?></td>
                                        <td><?= e($order['template_name_id'] ?? '-') ?></td>
                                        <td><?= e($order['currency']) ?> <?= e(number_format((float) $order['total_amount'], 0, ',', '.')) ?></td>
                                        <td><span class="badge-status"><?= e($order['status']) ?></span></td>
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
