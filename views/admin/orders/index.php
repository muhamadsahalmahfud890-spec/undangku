<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'orders'; require __DIR__ . '/../_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1>Kelola Pesanan &amp; Pembayaran</h1>
            </div>

            <div class="panel">
                <form method="get" action="<?= e(url('/admin/orders')) ?>" class="search-bar">
                    <select class="form-control" name="status">
                        <option value="">Semua Status</option>
                        <?php foreach (['pending_payment', 'awaiting_verification', 'paid', 'rejected', 'expired', 'cancelled'] as $st): ?>
                            <option value="<?= e($st) ?>" <?= ($statusFilter ?? '') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-outline">Filter</button>
                </form>

                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No. Pesanan</th>
                                <th>Pelanggan</th>
                                <th>Total (IDR)</th>
                                <th>Batas Bayar</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $o): ?>
                                <tr>
                                    <td><strong><?= e($o['order_number']) ?></strong></td>
                                    <td>
                                        <?= e($o['customer_name']) ?>
                                        <div class="auth-sub" style="margin: 0;"><?= e($o['customer_email']) ?></div>
                                    </td>
                                    <td>IDR <?= e(number_format((float) $o['total_amount'], 0, ',', '.')) ?></td>
                                    <td><?= e($o['expires_at'] ?? '-') ?></td>
                                    <td>
                                        <span class="badge-status <?= $o['status'] === 'paid' ? 'badge-active' : ($o['status'] === 'expired' || $o['status'] === 'rejected' ? 'badge-danger' : '') ?>">
                                            <?= e($o['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="<?= e(url('/admin/orders/' . (int) $o['id'])) ?>" class="btn btn-outline btn-sm">Periksa</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
