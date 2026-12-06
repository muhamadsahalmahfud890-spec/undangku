<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'cms_reviews'; require __DIR__ . '/../_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1>Moderasi Review Pelanggan</h1>
            </div>

            <div class="panel">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Pelanggan &amp; Pesanan</th>
                                <th>Rating</th>
                                <th>Ulasan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reviews as $rv): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($rv['customer_name']) ?></strong>
                                        <div class="auth-sub" style="margin:0;"><?= e($rv['order_number'] ?? '-') ?></div>
                                    </td>
                                    <td><?= (int) $rv['rating'] ?>/5</td>
                                    <td><?= e($rv['comment']) ?></td>
                                    <td>
                                        <span class="badge-status <?= (int) $rv['is_published'] === 1 ? 'badge-active' : '' ?>">
                                            <?= (int) $rv['is_published'] === 1 ? 'Disetujui (Publik)' : 'Tersembunyi' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="post" action="<?= e(url('/admin/reviews/' . (int) $rv['id'] . '/toggle')) ?>" class="inline-form">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline btn-sm">
                                                <?= (int) $rv['is_published'] === 1 ? 'Sembunyikan' : 'Setujui' ?>
                                            </button>
                                        </form>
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
