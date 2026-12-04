<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'customers'; require __DIR__ . '/_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1>Kelola Pelanggan</h1>
            </div>

            <div class="panel">
                <form method="get" action="<?= e(url('/admin/customers')) ?>" class="search-bar">
                    <input class="form-control" type="search" name="q" value="<?= e($search ?? '') ?>" placeholder="Cari nama atau email pelanggan...">
                    <button type="submit" class="btn btn-outline">Cari</button>
                </form>

                <?php if (empty($customers)): ?>
                    <p class="auth-sub">Tidak ada data pelanggan ditemukan.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>Provider</th>
                                    <th>Status</th>
                                    <th>Login Terakhir</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($customers as $cust): ?>
                                    <tr>
                                        <td><strong><?= e($cust['full_name']) ?></strong></td>
                                        <td><?= e($cust['email']) ?></td>
                                        <td><span class="badge-status"><?= e($cust['auth_provider']) ?></span></td>
                                        <td>
                                            <?php if ($cust['status'] === 'active'): ?>
                                                <span class="badge-status badge-active">active</span>
                                            <?php elseif ($cust['status'] === 'suspended'): ?>
                                                <span class="badge-status badge-danger">suspended</span>
                                            <?php else: ?>
                                                <span class="badge-status"><?= e($cust['status']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= e($cust['last_login_at'] ?? '-') ?></td>
                                        <td>
                                            <form method="post" action="<?= e(url('/admin/customers/' . (int) $cust['id'] . '/toggle-status')) ?>" class="inline-form">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline btn-sm">
                                                    <?= $cust['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                </button>
                                            </form>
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
