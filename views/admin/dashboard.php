<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'dashboard'; require __DIR__ . '/_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1>Dashboard Admin</h1>
                <span class="badge-status badge-active">2FA Terverifikasi</span>
            </div>

            <div class="stats-row">
                <div class="stat-card">
                    <div class="stat-label">Total Pelanggan</div>
                    <div class="stat-num"><?= (int) ($stats['users_total'] ?? 0) ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Pelanggan Aktif</div>
                    <div class="stat-num"><?= (int) ($stats['users_active'] ?? 0) ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Akun Admin</div>
                    <div class="stat-num"><?= (int) ($stats['admins_total'] ?? 0) ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Pesanan</div>
                    <div class="stat-num"><?= (int) ($stats['orders_total'] ?? 0) ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Undangan</div>
                    <div class="stat-num"><?= (int) ($stats['invitations_total'] ?? 0) ?></div>
                </div>
            </div>

            <div class="panel">
                <h2>Aktivitas Audit Terbaru</h2>
                <?php if (empty($recentLogs)): ?>
                    <p class="auth-sub">Belum ada catatan aktivitas.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>Aktor</th>
                                    <th>Aksi</th>
                                    <th>Entitas</th>
                                    <th>IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentLogs as $log): ?>
                                    <tr>
                                        <td><?= e($log['created_at']) ?></td>
                                        <td>
                                            <span class="badge-status"><?= e($log['actor_type']) ?></span>
                                            <?= e($log['admin_name'] ?? $log['user_name'] ?? '-') ?>
                                        </td>
                                        <td><code><?= e($log['action']) ?></code></td>
                                        <td><?= e($log['entity_type']) ?> #<?= e((string) ($log['entity_id'] ?? '-')) ?></td>
                                        <td><?= e($log['ip_address'] ?? '-') ?></td>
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
