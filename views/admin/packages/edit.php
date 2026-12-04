<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'packages'; require __DIR__ . '/../_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1>Edit Paket: <?= e($package['name_id']) ?></h1>
                <a href="<?= e(url('/admin/packages')) ?>" class="btn btn-outline">&larr; Kembali</a>
            </div>

            <div class="panel">
                <h2>Informasi, Harga, &amp; Durasi Paket</h2>
                <form method="post" action="<?= e(url('/admin/packages/' . (int) $package['id'] . '/update')) ?>">
                    <?= csrf_field() ?>
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label" for="name_id">Nama Paket (ID)</label>
                            <input class="form-control" type="text" id="name_id" name="name_id" value="<?= e($package['name_id']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="name_en">Nama Paket (EN)</label>
                            <input class="form-control" type="text" id="name_en" name="name_en" value="<?= e($package['name_en']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="price">Harga (IDR)</label>
                            <input class="form-control" type="number" step="0.01" min="0" id="price" name="price" value="<?= e((string) $package['price']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="discount_price">Harga Diskon (Opsional)</label>
                            <input class="form-control" type="number" step="0.01" min="0" id="discount_price" name="discount_price" value="<?= e((string) ($package['discount_price'] ?? '')) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="duration_days">Durasi Aktif (Hari)</label>
                            <input class="form-control" type="number" min="1" id="duration_days" name="duration_days" value="<?= e((string) ($package['duration_days'] ?? '')) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="status">Status</label>
                            <select class="form-control" id="status" name="status">
                                <option value="draft" <?= $package['status'] === 'draft' ? 'selected' : '' ?>>draft</option>
                                <option value="active" <?= $package['status'] === 'active' ? 'selected' : '' ?>>active</option>
                                <option value="archived" <?= $package['status'] === 'archived' ? 'selected' : '' ?>>archived</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="max_invitations">Maks. Undangan</label>
                            <input class="form-control" type="number" min="1" id="max_invitations" name="max_invitations" value="<?= (int) $package['max_invitations'] ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="max_photos">Maks. Foto</label>
                            <input class="form-control" type="number" min="1" id="max_photos" name="max_photos" value="<?= (int) $package['max_photos'] ?>">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan Paket</button>
                </form>
            </div>

            <div class="panel">
                <h2>Kelola Fasilitas Paket</h2>
                <form method="post" action="<?= e(url('/admin/packages/' . (int) $package['id'] . '/features')) ?>" class="grid-2" style="margin-bottom: 1.25rem;">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label class="form-label" for="feature_key">Kode Fitur</label>
                        <input class="form-control" type="text" id="feature_key" name="feature_key" placeholder="custom_domain" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="feature_value">Nilai (Opsional)</label>
                        <input class="form-control" type="text" id="feature_value" name="feature_value" placeholder="Aktif / 20 Foto">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="label_id">Label (ID)</label>
                        <input class="form-control" type="text" id="label_id" name="label_id" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="label_en">Label (EN)</label>
                        <input class="form-control" type="text" id="label_en" name="label_en" required>
                    </div>
                    <div class="form-group">
                        <label class="form-check">
                            <input type="checkbox" name="is_included" value="1" checked>
                            <span>Termasuk dalam paket</span>
                        </label>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-outline">+ Tambah Fasilitas</button>
                    </div>
                </form>

                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Label (ID / EN)</th>
                                <th>Nilai</th>
                                <th>Termasuk</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ((array) ($package['features'] ?? []) as $feat): ?>
                                <tr>
                                    <td><code><?= e($feat['feature_key']) ?></code></td>
                                    <td><?= e($feat['label_id']) ?> / <?= e($feat['label_en']) ?></td>
                                    <td><?= e($feat['feature_value'] ?? '-') ?></td>
                                    <td><?= (int) $feat['is_included'] === 1 ? 'Ya' : 'Tidak' ?></td>
                                    <td>
                                        <form method="post" action="<?= e(url('/admin/packages/' . (int) $package['id'] . '/features/' . (int) $feat['id'] . '/delete')) ?>" class="inline-form">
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
