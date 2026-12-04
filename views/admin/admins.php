<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'admins'; require __DIR__ . '/_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1>Kelola Akun Admin</h1>
            </div>

            <div class="grid-2">
                <div class="panel">
                    <h2>Tambah Admin Baru</h2>
                    <p class="auth-sub">Semua admin memiliki hak akses yang sama (tidak ada role super-admin).</p>

                    <form method="post" action="<?= e(url('/admin/admins')) ?>">
                        <?= csrf_field() ?>

                        <div class="form-group">
                            <label class="form-label" for="name">Nama Admin</label>
                            <input class="form-control" type="text" id="name" name="name" value="<?= e(old('name')) ?>" required minlength="2">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="email">Email Admin</label>
                            <input class="form-control" type="email" id="email" name="email" value="<?= e(old('email')) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="password">Password Awal</label>
                            <input class="form-control" type="password" id="password" name="password" required minlength="8">
                        </div>

                        <button type="submit" class="btn btn-primary">Tambah Admin</button>
                    </form>
                </div>

                <div class="panel">
                    <h2>Daftar Akun Admin</h2>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($admins as $item): ?>
                                    <?php $isSelf = (int) $item['id'] === (int) ($admin['id'] ?? 0); ?>
                                    <tr>
                                        <td><strong><?= e($item['name']) ?></strong> <?= $isSelf ? '(Anda)' : '' ?></td>
                                        <td><?= e($item['email']) ?></td>
                                        <td>
                                            <?php if ((int) $item['is_active'] === 1): ?>
                                                <span class="badge-status badge-active">Aktif</span>
                                            <?php else: ?>
                                                <span class="badge-status badge-danger">Nonaktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!$isSelf): ?>
                                                <form method="post" action="<?= e(url('/admin/admins/' . (int) $item['id'] . '/toggle-status')) ?>" class="inline-form">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-outline btn-sm">
                                                        <?= (int) $item['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="auth-sub">-</span>
                                            <?php endif; ?>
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
