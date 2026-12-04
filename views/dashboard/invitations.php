<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'invitations'; require __DIR__ . '/_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1><?= current_lang() === 'en' ? 'My Invitations' : 'Daftar Undangan' ?></h1>
            </div>

            <div class="panel">
                <?php if (empty($invitations)): ?>
                    <p class="auth-sub"><?= current_lang() === 'en' ? 'No invitations found.' : 'Belum ada undangan digital.' ?></p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Judul</th>
                                    <th>Slug</th>
                                    <th>Mempelai</th>
                                    <th>Tema</th>
                                    <th>RSVP</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($invitations as $inv): ?>
                                    <tr>
                                        <td><strong><?= e($inv['title']) ?></strong></td>
                                        <td><code>/<?= e($inv['slug']) ?></code></td>
                                        <td><?= e($inv['groom_name']) ?> &amp; <?= e($inv['bride_name']) ?></td>
                                        <td><?= e($inv['template_name_id']) ?></td>
                                        <td><?= (int) ($inv['rsvp_count'] ?? 0) ?></td>
                                        <td><span class="badge-status <?= $inv['status'] === 'published' ? 'badge-active' : '' ?>"><?= e($inv['status']) ?></span></td>
                                        <td><a href="<?= e(url('/editor/' . (int) $inv['id'])) ?>" class="btn btn-outline btn-sm">Buka Editor</a></td>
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
