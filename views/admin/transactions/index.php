<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'transactions'; require __DIR__ . '/../_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1>Riwayat Transaksi Pembayaran</h1>
            </div>

            <div class="panel">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kode Transaksi</th>
                                <th>No. Pesanan</th>
                                <th>Pelanggan</th>
                                <th>Metode</th>
                                <th>Nominal</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $tx): ?>
                                <tr>
                                    <td><code><?= e($tx['transaction_code']) ?></code></td>
                                    <td><strong><?= e($tx['order_number']) ?></strong></td>
                                    <td><?= e($tx['customer_name']) ?></td>
                                    <td><?= e($tx['payment_method']) ?></td>
                                    <td>IDR <?= e(number_format((float) $tx['amount'], 0, ',', '.')) ?></td>
                                    <td><span class="badge-status <?= $tx['status'] === 'verified' ? 'badge-active' : ($tx['status'] === 'rejected' || $tx['status'] === 'failed' ? 'badge-danger' : '') ?>"><?= e($tx['status']) ?></span></td>
                                    <td><?= e($tx['created_at']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
