<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'deleted_inv'; require __DIR__ . '/../_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1>Retensi &amp; Pemulihan Undangan (30 Hari)</h1>
                <form method="post" action="<?= e(url('/admin/invitations/purge-expired')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline btn-sm">Hapus Permanen Lewat Retensi</button>
                </form>
            </div>

            <div class="panel">
                <?php if (empty($deletedInvitations)): ?>
                    <p class="auth-sub">Tidak ada undangan terhapus dalam daftar retensi.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Judul &amp; Slug</th>
                                    <th>Pemilik</th>
                                    <th>Dihapus Pada</th>
                                    <th>Batas Retensi</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($deletedInvitations as $d): ?>
                                    <tr>
                                        <td>
                                            <strong><?= e($d['title']) ?></strong>
                                            <div class="auth-sub" style="margin: 0;">/<?= e($d['slug']) ?></div>
                                        </td>
                                        <td><?= e($d['owner_name']) ?></td>
                                        <td><?= e($d['deleted_at']) ?></td>
                                        <td><?= e($d['purge_after'] ?? '-') ?></td>
                                        <td>
                                            <form method="post" action="<?= e(url('/admin/invitations/' . (int) $d['id'] . '/restore')) ?>" class="inline-form">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-primary btn-sm">Pulihkan</button>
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
