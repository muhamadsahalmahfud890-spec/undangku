<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'cms_blog'; require __DIR__ . '/../_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1>Kelola Blog, Kategori, &amp; SEO</h1>
            </div>

            <div class="panel">
                <h2>Tambah Kategori Blog</h2>
                <form method="post" action="<?= e(url('/admin/blog/categories')) ?>" class="grid-2">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label class="form-label">Nama Kategori (ID)</label>
                        <input class="form-control" type="text" name="name_id" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nama Kategori (EN)</label>
                        <input class="form-control" type="text" name="name_en" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Slug</label>
                        <input class="form-control" type="text" name="slug">
                    </div>
                    <div class="form-group" style="display:flex;align-items:flex-end;">
                        <button type="submit" class="btn btn-outline">+ Tambah Kategori</button>
                    </div>
                </form>
            </div>

            <div class="panel">
                <h2>Tulis Artikel Baru</h2>
                <form method="post" action="<?= e(url('/admin/blog/articles')) ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label">Kategori</label>
                            <select class="form-control" name="category_id" required>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int) $cat['id'] ?>"><?= e($cat['name_id']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Status</label>
                            <select class="form-control" name="status">
                                <option value="published">published</option>
                                <option value="draft">draft</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Judul (ID)</label>
                            <input class="form-control" type="text" name="title_id" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Judul (EN)</label>
                            <input class="form-control" type="text" name="title_en">
                        </div>
                        <div class="form-group">
                            <label class="form-label">URL Slug</label>
                            <input class="form-control" type="text" name="slug">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Gambar Sampul (JPG/PNG/WebP)</label>
                            <input class="form-control" type="file" name="thumbnail_file" accept="image/jpeg,image/png,image/webp">
                        </div>
                        <div class="form-group">
                            <label class="form-label">SEO Title (ID)</label>
                            <input class="form-control" type="text" name="seo_title_id">
                        </div>
                        <div class="form-group">
                            <label class="form-label">SEO Title (EN)</label>
                            <input class="form-control" type="text" name="seo_title_en">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Meta Description (ID)</label>
                            <input class="form-control" type="text" name="meta_description_id">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Meta Description (EN)</label>
                            <input class="form-control" type="text" name="meta_description_en">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Konten (ID)</label>
                            <textarea class="form-control" name="content_id" rows="4" required></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Konten (EN)</label>
                            <textarea class="form-control" name="content_en" rows="4"></textarea>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">+ Simpan Artikel</button>
                </form>
            </div>

            <div class="panel">
                <h2>Daftar Artikel Blog</h2>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Judul &amp; Slug</th>
                                <th>Kategori</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($articles as $art): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($art['title_id']) ?></strong>
                                        <div class="auth-sub" style="margin:0;">/blog/<?= e($art['slug']) ?></div>
                                    </td>
                                    <td><?= e($art['category_name_id']) ?></td>
                                    <td><span class="badge-status <?= $art['status'] === 'published' ? 'badge-active' : '' ?>"><?= e($art['status']) ?></span></td>
                                    <td>
                                        <form method="post" action="<?= e(url('/admin/blog/articles/' . (int) $art['id'] . '/toggle')) ?>" class="inline-form">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline btn-sm"><?= $art['status'] === 'published' ? 'Jadikan Draft' : 'Publikasikan' ?></button>
                                        </form>
                                        <form method="post" action="<?= e(url('/admin/blog/articles/' . (int) $art['id'] . '/delete')) ?>" class="inline-form">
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
</section>
