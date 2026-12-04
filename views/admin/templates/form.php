<?php
$isEdit = !empty($template);
$actionUrl = $isEdit ? url('/admin/templates/' . (int) $template['id'] . '/update') : url('/admin/templates');
?>
<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'templates'; require __DIR__ . '/../_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1><?= $isEdit ? 'Edit Template' : 'Tambah Template Baru' ?></h1>
                <a href="<?= e(url('/admin/templates')) ?>" class="btn btn-outline">&larr; Kembali</a>
            </div>

            <div class="panel">
                <form method="post" action="<?= e($actionUrl) ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label" for="category_id">Kategori</label>
                            <select class="form-control" id="category_id" name="category_id" required>
                                <option value="">Pilih Kategori...</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int) $cat['id'] ?>" <?= ((int) ($template['category_id'] ?? old('category_id')) === (int) $cat['id']) ? 'selected' : '' ?>>
                                        <?= e($cat['name_id']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="code">Kode Template</label>
                            <input class="form-control" type="text" id="code" name="code" value="<?= e($template['code'] ?? old('code')) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="name_id">Nama (Indonesia)</label>
                            <input class="form-control" type="text" id="name_id" name="name_id" value="<?= e($template['name_id'] ?? old('name_id')) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="name_en">Nama (English)</label>
                            <input class="form-control" type="text" id="name_en" name="name_en" value="<?= e($template['name_en'] ?? old('name_en')) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="slug">Slug URL</label>
                            <input class="form-control" type="text" id="slug" name="slug" value="<?= e($template['slug'] ?? old('slug')) ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="base_price">Harga Template (IDR)</label>
                            <input class="form-control" type="number" step="0.01" min="0" id="base_price" name="base_price" value="<?= e((string) ($template['base_price'] ?? old('base_price', '0'))) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="status">Status</label>
                            <select class="form-control" id="status" name="status">
                                <?php $curStatus = $template['status'] ?? 'draft'; ?>
                                <option value="draft" <?= $curStatus === 'draft' ? 'selected' : '' ?>>draft (Nonaktif)</option>
                                <option value="active" <?= $curStatus === 'active' ? 'selected' : '' ?>>active (Aktif)</option>
                                <option value="archived" <?= $curStatus === 'archived' ? 'selected' : '' ?>>archived</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="view_path">View Path</label>
                            <input class="form-control" type="text" id="view_path" name="view_path" value="<?= e($template['view_path'] ?? 'invitations/themes/default') ?>">
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label" for="description_id">Deskripsi (Indonesia)</label>
                            <textarea class="form-control" id="description_id" name="description_id" rows="3"><?= e($template['description_id'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="description_en">Deskripsi (English)</label>
                            <textarea class="form-control" id="description_en" name="description_en" rows="3"><?= e($template['description_en'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label" for="thumbnail_url">URL Thumbnail</label>
                            <input class="form-control" type="text" id="thumbnail_url" name="thumbnail_url" value="<?= e($template['thumbnail_url'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="thumbnail_file">Atau Unggah Thumbnail (JPG/PNG/WEBP, maks 2MB)</label>
                            <input class="form-control" type="file" id="thumbnail_file" name="thumbnail_file" accept="image/jpeg,image/png,image/webp">
                        </div>
                    </div>

                    <?php if (!empty($tags)): ?>
                        <div class="form-group">
                            <span class="form-label">Tag Label (Hanya label, bukan filter)</span>
                            <div class="pill-row" style="justify-content: flex-start;">
                                <?php foreach ($tags as $tag): ?>
                                    <label class="form-check" style="background: var(--bg); padding: 0.35rem 0.7rem; border-radius: 999px; border: 1px solid var(--border);">
                                        <input type="checkbox" name="tag_ids[]" value="<?= (int) $tag['id'] ?>" <?= in_array((int) $tag['id'], $selectedTagIds ?? [], true) ? 'checked' : '' ?>>
                                        <span><?= e($tag['name_id']) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Buat Template' ?></button>
                </form>
            </div>

            <?php if ($isEdit): ?>
                <div class="panel">
                    <h2>Kelola Gambar Preview Template</h2>
                    <form method="post" action="<?= e(url('/admin/templates/' . (int) $template['id'] . '/previews')) ?>" enctype="multipart/form-data" class="grid-2" style="margin-bottom: 1.25rem;">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label class="form-label" for="preview_file">Unggah Gambar Preview</label>
                            <input class="form-control" type="file" id="preview_file" name="preview_file" accept="image/jpeg,image/png,image/webp">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="image_path">Atau URL / Path Gambar</label>
                            <input class="form-control" type="text" id="image_path" name="image_path" placeholder="/assets/images/preview-1.jpg">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="caption">Keterangan</label>
                            <input class="form-control" type="text" id="caption" name="caption">
                        </div>
                        <div class="form-group" style="display: flex; align-items: flex-end;">
                            <button type="submit" class="btn btn-outline">+ Tambah Gambar Preview</button>
                        </div>
                    </form>

                    <?php if (!empty($previews)): ?>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Path / URL</th>
                                        <th>Keterangan</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($previews as $pv): ?>
                                        <tr>
                                            <td><code><?= e($pv['image_path']) ?></code></td>
                                            <td><?= e($pv['caption'] ?? '-') ?></td>
                                            <td>
                                                <form method="post" action="<?= e(url('/admin/templates/' . (int) $template['id'] . '/previews/' . (int) $pv['id'] . '/delete')) ?>" class="inline-form">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-outline btn-sm">Hapus</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
