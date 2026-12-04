<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'favorites'; require __DIR__ . '/_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1><?= current_lang() === 'en' ? 'Favorite Templates' : 'Daftar Template Favorit' ?></h1>
            </div>

            <div class="panel">
                <?php if (empty($favorites)): ?>
                    <p class="auth-sub"><?= current_lang() === 'en' ? 'No favorite templates yet.' : 'Belum ada template favorit.' ?></p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama Template</th>
                                    <th>Kategori</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($favorites as $fav): ?>
                                    <tr>
                                        <td><code><?= e($fav['code']) ?></code></td>
                                        <td><strong><?= e(current_lang() === 'en' ? $fav['name_en'] : $fav['name_id']) ?></strong></td>
                                        <td><?= e(current_lang() === 'en' ? $fav['category_name_en'] : $fav['category_name_id']) ?></td>
                                        <td><span class="badge-status"><?= e($fav['status']) ?></span></td>
                                        <td>
                                            <form method="post" action="<?= e(url('/dashboard/favorites/' . (int) $fav['favorite_id'] . '/remove')) ?>" class="inline-form">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline btn-sm">
                                                    <?= current_lang() === 'en' ? 'Remove' : 'Hapus' ?>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
