<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'cms_banners'; require __DIR__ . '/../_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1>Kelola Banner Pengumuman</h1>
            </div>

            <div class="panel">
                <h2>Buat Banner Baru</h2>
                <p class="auth-sub">Banner tidak dapat ditutup pengunjung dan otomatis hilang setelah periode berakhir.</p>
                <form method="post" action="<?= e(url('/admin/banners')) ?>">
                    <?= csrf_field() ?>
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label">Judul (Indonesia)</label>
                            <input class="form-control" type="text" name="title_id" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Judul (English)</label>
                            <input class="form-control" type="text" name="title_en" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Isi Pengumuman (Indonesia)</label>
                            <textarea class="form-control" name="content_id" rows="2" required></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Isi Pengumuman (English)</label>
                            <textarea class="form-control" name="content_en" rows="2" required></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Mulai Tayang</label>
                            <input class="form-control" type="datetime-local" name="starts_at" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Berakhir Pada</label>
                            <input class="form-control" type="datetime-local" name="ends_at" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-check">
                            <input type="checkbox" name="is_active" value="1" checked>
                            <span>Aktif</span>
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary">+ Simpan Banner</button>
                </form>
            </div>

            <div class="panel">
                <h2>Daftar Banner</h2>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Judul</th>
                                <th>Periode</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($banners as $b): ?>
                                <tr>
                                    <td><strong><?= e($b['title_id']) ?></strong></td>
                                    <td><?= e($b['starts_at']) ?> s.d. <?= e($b['ends_at']) ?></td>
                                    <td><span class="badge-status <?= (int) $b['is_active'] === 1 ? 'badge-active' : 'badge-danger' ?>"><?= (int) $b['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                                    <td>
                                        <form method="post" action="<?= e(url('/admin/banners/' . (int) $b['id'] . '/toggle')) ?>" class="inline-form">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline btn-sm"><?= (int) $b['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                                        </form>
                                        <form method="post" action="<?= e(url('/admin/banners/' . (int) $b['id'] . '/delete')) ?>" class="inline-form">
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
