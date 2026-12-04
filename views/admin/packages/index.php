<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'packages'; require __DIR__ . '/../_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1>Kelola Paket &amp; Fasilitas</h1>
            </div>

            <div class="panel">
                <h2>Tambah Paket Baru</h2>
                <form method="post" action="<?= e(url('/admin/packages')) ?>">
                    <?= csrf_field() ?>
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label" for="code">Kode Paket</label>
                            <input class="form-control" type="text" id="code" name="code" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="slug">Slug</label>
                            <input class="form-control" type="text" id="slug" name="slug">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="name_id">Nama Paket (ID)</label>
                            <input class="form-control" type="text" id="name_id" name="name_id" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="name_en">Nama Paket (EN)</label>
                            <input class="form-control" type="text" id="name_en" name="name_en" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="price">Harga (IDR)</label>
                            <input class="form-control" type="number" step="0.01" min="0" id="price" name="price" value="0" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="duration_days">Durasi Aktif (Hari, kosongkan jika fleksibel)</label>
                            <input class="form-control" type="number" min="1" id="duration_days" name="duration_days">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="status">Status</label>
                            <select class="form-control" id="status" name="status">
                                <option value="draft">draft</option>
                                <option value="active">active</option>
                                <option value="archived">archived</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">+ Tambah Paket</button>
                </form>
            </div>

            <div class="panel">
                <h2>Daftar Paket</h2>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama</th>
                                <th>Harga</th>
                                <th>Durasi</th>
                                <th>Fasilitas</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($packages as $pkg): ?>
                                <tr>
                                    <td><code><?= e($pkg['code']) ?></code></td>
                                    <td><strong><?= e($pkg['name_id']) ?></strong></td>
                                    <td>Rp <?= e(number_format((float) $pkg['price'], 0, ',', '.')) ?></td>
                                    <td><?= $pkg['duration_days'] !== null ? (int) $pkg['duration_days'] . ' Hari' : 'Fleksibel' ?></td>
                                    <td><?= (int) ($pkg['feature_count'] ?? 0) ?> item</td>
                                    <td><span class="badge-status <?= $pkg['status'] === 'active' ? 'badge-active' : '' ?>"><?= e($pkg['status']) ?></span></td>
                                    <td>
                                        <a href="<?= e(url('/admin/packages/' . (int) $pkg['id'] . '/edit')) ?>" class="btn btn-outline btn-sm">Edit &amp; Fasilitas</a>
                                        <form method="post" action="<?= e(url('/admin/packages/' . (int) $pkg['id'] . '/delete')) ?>" class="inline-form">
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
