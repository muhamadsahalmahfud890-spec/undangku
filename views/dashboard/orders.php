<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'orders'; require __DIR__ . '/_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1><?= current_lang() === 'en' ? 'Order History' : 'Riwayat Pesanan' ?></h1>
            </div>

            <div class="panel">
                <?php if (empty($orders)): ?>
                    <p class="auth-sub"><?= current_lang() === 'en' ? 'You have no orders yet.' : 'Anda belum memiliki pesanan.' ?></p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No. Pesanan</th>
                                    <th>Snapshot Paket</th>
                                    <th>Snapshot Tema</th>
                                    <th>Subtotal</th>
                                    <th>Diskon</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td><strong><?= e($order['order_number']) ?></strong></td>
                                        <td><?= e($order['item_name_snapshot'] ?? '-') ?></td>
                                        <td><?= e($order['template_name_snapshot'] ?? '-') ?></td>
                                        <td><?= e($order['currency']) ?> <?= e(number_format((float) $order['subtotal_amount'], 0, ',', '.')) ?></td>
                                        <td><?= e($order['currency']) ?> <?= e(number_format((float) $order['discount_amount'], 0, ',', '.')) ?></td>
                                        <td><strong><?= e($order['currency']) ?> <?= e(number_format((float) $order['total_amount'], 0, ',', '.')) ?></strong></td>
                                        <td><span class="badge-status"><?= e($order['status']) ?></span></td>
                                        <td><?= e($order['created_at']) ?></td>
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
