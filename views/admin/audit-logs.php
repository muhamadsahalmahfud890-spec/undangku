<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'audit'; require __DIR__ . '/_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1>Audit Log Aktivitas</h1>
            </div>

            <div class="panel">
                <?php if (empty($logs)): ?>
                    <p class="auth-sub">Belum ada audit log.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>Aktor</th>
                                    <th>Aksi</th>
                                    <th>Entitas</th>
                                    <th>Perubahan</th>
                                    <th>IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td><?= e($log['created_at']) ?></td>
                                        <td>
                                            <span class="badge-status"><?= e($log['actor_type']) ?></span>
                                            <div><?= e($log['admin_name'] ?? $log['user_name'] ?? '-') ?></div>
                                        </td>
                                        <td><code><?= e($log['action']) ?></code></td>
                                        <td><?= e($log['entity_type']) ?> #<?= e((string) ($log['entity_id'] ?? '-')) ?></td>
                                        <td><small><?= e($log['new_values_json'] ?? $log['old_values_json'] ?? '-') ?></small></td>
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
