<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'templates'; require __DIR__ . '/../_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1>Kelola Template Undangan</h1>
                <a href="<?= e(url('/admin/templates/create')) ?>" class="btn btn-primary">+ Tambah Template</a>
            </div>

            <div class="panel">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Template</th>
                                <th>Kategori</th>
                                <th>Harga</th>
                                <th>Preview</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($templates as $tpl): ?>
                                <tr>
                                    <td><code><?= e($tpl['code']) ?></code></td>
                                    <td>
                                        <strong><?= e($tpl['name_id']) ?></strong>
                                        <div style="font-size: 0.8rem; color: var(--text-muted);">/templates/<?= e($tpl['slug']) ?></div>
                                    </td>
                                    <td><?= e($tpl['category_name_id']) ?></td>
                                    <td>Rp <?= e(number_format((float) ($tpl['base_price'] ?? 0), 0, ',', '.')) ?></td>
                                    <td><?= (int) ($tpl['preview_count'] ?? 0) ?> gambar</td>
                                    <td>
                                        <span class="badge-status <?= $tpl['status'] === 'active' ? 'badge-active' : ($tpl['status'] === 'archived' ? 'badge-danger' : '') ?>">
                                            <?= e($tpl['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">
                                            <a href="<?= e(url('/admin/templates/' . (int) $tpl['id'] . '/edit')) ?>" class="btn btn-outline btn-sm">Edit</a>
                                            <form method="post" action="<?= e(url('/admin/templates/' . (int) $tpl['id'] . '/status')) ?>" class="inline-form">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="status" value="<?= $tpl['status'] === 'active' ? 'draft' : 'active' ?>">
                                                <button type="submit" class="btn btn-outline btn-sm">
                                                    <?= $tpl['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                </button>
                                            </form>
                                            <form method="post" action="<?= e(url('/admin/templates/' . (int) $tpl['id'] . '/delete')) ?>" class="inline-form">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline btn-sm">Hapus</button>
                                            </form>
                                        </div>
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
