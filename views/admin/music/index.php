<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'music'; require __DIR__ . '/../_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1>Kelola Katalog Musik</h1>
            </div>

            <div class="panel">
                <h2>Tambah Musik Latar</h2>
                <form method="post" action="<?= e(url('/admin/music')) ?>">
                    <?= csrf_field() ?>
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label" for="title">Judul Lagu</label>
                            <input class="form-control" type="text" id="title" name="title" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="artist">Artis</label>
                            <input class="form-control" type="text" id="artist" name="artist">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="genre">Genre</label>
                            <input class="form-control" type="text" id="genre" name="genre">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="duration_seconds">Durasi (Detik)</label>
                            <input class="form-control" type="number" min="1" id="duration_seconds" name="duration_seconds">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="audio_url">URL / Path Audio</label>
                        <input class="form-control" type="text" id="audio_url" name="audio_url" placeholder="/assets/audio/sample.mp3" required>
                    </div>
                    <div class="form-group">
                        <label class="form-check">
                            <input type="checkbox" name="is_active" value="1" checked>
                            <span>Aktif di katalog</span>
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary">+ Tambah Musik</button>
                </form>
            </div>

            <div class="panel">
                <h2>Daftar Musik</h2>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Judul</th>
                                <th>Artis</th>
                                <th>Genre</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tracks as $track): ?>
                                <tr>
                                    <td><strong><?= e($track['title']) ?></strong></td>
                                    <td><?= e($track['artist'] ?? '-') ?></td>
                                    <td><?= e($track['genre'] ?? '-') ?></td>
                                    <td><span class="badge-status <?= (int) $track['is_active'] === 1 ? 'badge-active' : 'badge-danger' ?>"><?= (int) $track['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                                    <td>
                                        <form method="post" action="<?= e(url('/admin/music/' . (int) $track['id'] . '/toggle')) ?>" class="inline-form">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline btn-sm"><?= (int) $track['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                                        </form>
                                        <form method="post" action="<?= e(url('/admin/music/' . (int) $track['id'] . '/delete')) ?>" class="inline-form">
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
