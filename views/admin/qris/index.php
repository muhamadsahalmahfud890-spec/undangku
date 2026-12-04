<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'qris'; require __DIR__ . '/../_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1>Kelola QRIS &amp; Rekening Bank</h1>
            </div>

            <div class="panel">
                <h2>Tambah Saluran Pembayaran Manual</h2>
                <form method="post" action="<?= e(url('/admin/qris')) ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label" for="channel_type">Tipe</label>
                            <select class="form-control" id="channel_type" name="channel_type">
                                <option value="bank_transfer">Transfer Bank</option>
                                <option value="qris">QRIS</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="name">Nama Bank / QRIS</label>
                            <input class="form-control" type="text" id="name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="account_number">Nomor Rekening (untuk Bank)</label>
                            <input class="form-control" type="text" id="account_number" name="account_number">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="account_holder_name">Atas Nama</label>
                            <input class="form-control" type="text" id="account_holder_name" name="account_holder_name">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="qris_file">Unggah Gambar QRIS (JPG/PNG/WebP)</label>
                            <input class="form-control" type="file" id="qris_file" name="qris_file" accept="image/jpeg,image/png,image/webp">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="qris_image_path">Atau URL/Path Gambar QRIS</label>
                            <input class="form-control" type="text" id="qris_image_path" name="qris_image_path">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="instructions">Instruksi Pembayaran</label>
                        <textarea class="form-control" id="instructions" name="instructions" rows="2"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-check">
                            <input type="checkbox" name="is_active" value="1" checked>
                            <span>Aktif</span>
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary">+ Tambah Saluran</button>
                </form>
            </div>

            <div class="panel">
                <h2>Daftar Saluran Pembayaran</h2>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Tipe</th>
                                <th>Nama</th>
                                <th>Detail</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($channels as $ch): ?>
                                <tr>
                                    <td><span class="badge-status"><?= e($ch['channel_type']) ?></span></td>
                                    <td><strong><?= e($ch['name']) ?></strong></td>
                                    <td>
                                        <?= e($ch['account_number'] ?? $ch['qris_image_path'] ?? '-') ?>
                                        <div class="auth-sub" style="margin: 0;"><?= e($ch['account_holder_name'] ?? '') ?></div>
                                    </td>
                                    <td><span class="badge-status <?= (int) $ch['is_active'] === 1 ? 'badge-active' : 'badge-danger' ?>"><?= (int) $ch['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                                    <td>
                                        <form method="post" action="<?= e(url('/admin/qris/' . (int) $ch['id'] . '/toggle')) ?>" class="inline-form">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline btn-sm"><?= (int) $ch['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                                        </form>
                                        <form method="post" action="<?= e(url('/admin/qris/' . (int) $ch['id'] . '/delete')) ?>" class="inline-form">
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
