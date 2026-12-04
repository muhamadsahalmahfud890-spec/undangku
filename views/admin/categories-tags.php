<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'taxonomy'; require __DIR__ . '/_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1>Kategori &amp; Tag Template</h1>
            </div>

            <div class="grid-2">
                <div class="panel">
                    <h2>Tambah Kategori</h2>
                    <form method="post" action="<?= e(url('/admin/categories')) ?>">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label class="form-label" for="cat_name_id">Nama Kategori (ID)</label>
                            <input class="form-control" type="text" id="cat_name_id" name="name_id" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="cat_name_en">Nama Kategori (EN)</label>
                            <input class="form-control" type="text" id="cat_name_en" name="name_en" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="cat_slug">Slug</label>
                            <input class="form-control" type="text" id="cat_slug" name="slug">
                        </div>
                        <div class="form-group">
                            <label class="form-check">
                                <input type="checkbox" name="is_active" value="1" checked>
                                <span>Aktif</span>
                            </label>
                        </div>
                        <button type="submit" class="btn btn-primary">Tambah Kategori</button>
                    </form>
                </div>

                <div class="panel">
                    <h2>Tambah Tag Label</h2>
                    <p class="auth-sub">Tag hanya berfungsi sebagai label pada template, bukan filter pencarian.</p>
                    <form method="post" action="<?= e(url('/admin/tags')) ?>">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label class="form-label" for="tag_name_id">Nama Tag (ID)</label>
                            <input class="form-control" type="text" id="tag_name_id" name="name_id" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="tag_name_en">Nama Tag (EN)</label>
                            <input class="form-control" type="text" id="tag_name_en" name="name_en" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="tag_slug">Slug</label>
                            <input class="form-control" type="text" id="tag_slug" name="slug">
                        </div>
                        <button type="submit" class="btn btn-outline">Tambah Tag</button>
                    </form>
                </div>
            </div>

            <div class="grid-2">
                <div class="panel">
                    <h2>Daftar Kategori (Urut Abjad)</h2>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Template</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $cat): ?>
                                    <tr>
                                        <td>
                                            <strong><?= e($cat['name_id']) ?></strong>
                                            <div style="font-size: 0.78rem; color: var(--text-muted);"><?= e($cat['slug']) ?></div>
                                        </td>
                                        <td><?= (int) ($cat['template_count'] ?? 0) ?></td>
                                        <td>
                                            <form method="post" action="<?= e(url('/admin/categories/' . (int) $cat['id'] . '/delete')) ?>" class="inline-form">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline btn-sm">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="panel">
                    <h2>Daftar Tag</h2>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nama Tag</th>
                                    <th>Slug</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tags as $tag): ?>
                                    <tr>
                                        <td><strong><?= e($tag['name_id']) ?></strong></td>
                                        <td><code><?= e($tag['slug']) ?></code></td>
                                        <td>
                                            <form method="post" action="<?= e(url('/admin/tags/' . (int) $tag['id'] . '/delete')) ?>" class="inline-form">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline btn-sm">Hapus</button>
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
    </div>
</section>
