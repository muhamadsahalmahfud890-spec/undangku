<?php
$activeMenu = 'support_settings';
$schedules = $schedules ?? [];
$holidays = $holidays ?? [];
$emailLogs = $emailLogs ?? [];
$waConfig = $waConfig ?? [];
$csStatus = $csStatus ?? [];
?>
<div class="dashboard-layout">
    <?php include __DIR__ . '/../_sidebar.php'; ?>
    <div class="dash-main">
        <div class="dash-header">
            <div>
                <h1>Jadwal Layanan CS, Hari Libur &amp; WhatsApp</h1>
                <p>Status saat ini (WIB): <strong><?= e($csStatus['status_label_id'] ?? '') ?></strong> — <?= e($csStatus['detail_id'] ?? '') ?></p>
            </div>
        </div>

        <div class="card" style="margin-bottom:1.25rem;">
            <h2>Jadwal Operasional Live Chat (Senin–Sabtu 08:00–20:00 WIB, Minggu Offline)</h2>
            <form method="POST" action="<?= e(url('/admin/support/schedules')) ?>">
                <?= csrf_field() ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Hari</th>
                            <th>Buka</th>
                            <th>Jam Buka</th>
                            <th>Jam Tutup</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($schedules as $s): ?>
                            <?php $dow = (int) $s['day_of_week']; ?>
                            <tr>
                                <td><strong><?= e($s['day_name_id']) ?></strong></td>
                                <td>
                                    <?php if ($dow === 0): ?>
                                        <span class="badge-status">Minggu Offline (Tutup Penuh)</span>
                                    <?php else: ?>
                                        <label><input type="checkbox" name="is_open[<?= $dow ?>]" value="1" <?= (int) $s['is_open'] === 1 ? 'checked' : '' ?>> Aktif</label>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <input type="time" name="open_time[<?= $dow ?>]" value="<?= e(substr((string) ($s['open_time'] ?? '08:00'), 0, 5)) ?>" <?= $dow === 0 ? 'disabled' : '' ?>>
                                </td>
                                <td>
                                    <input type="time" name="close_time[<?= $dow ?>]" value="<?= e(substr((string) ($s['close_time'] ?? '20:00'), 0, 5)) ?>" <?= $dow === 0 ? 'disabled' : '' ?>>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <button type="submit" class="btn btn-primary" style="margin-top:0.75rem;">Simpan Jadwal CS</button>
            </form>
        </div>

        <div class="card" style="margin-bottom:1.25rem;">
            <h2>Libur Nasional &amp; Libur Khusus</h2>
            <form method="POST" action="<?= e(url('/admin/support/holidays')) ?>" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:0.75rem;margin-bottom:1rem;">
                <?= csrf_field() ?>
                <div class="form-group" style="margin:0;">
                    <label for="holDate">Tanggal</label>
                    <input id="holDate" type="date" name="holiday_date" required>
                </div>
                <div class="form-group" style="margin:0;">
                    <label for="holNameId">Nama Libur (ID)</label>
                    <input id="holNameId" type="text" name="name_id" required placeholder="Hari Raya / Cuti Bersama">
                </div>
                <div class="form-group" style="margin:0;">
                    <label for="holNameEn">Holiday Name (EN)</label>
                    <input id="holNameEn" type="text" name="name_en" required placeholder="National Holiday">
                </div>
                <div class="form-group" style="margin:0;align-self:end;">
                    <button type="submit" class="btn btn-primary">Tambah Hari Libur</button>
                </div>
            </form>

            <?php if ($holidays === []): ?>
                <p class="text-muted">Belum ada tanggal libur terdaftar.</p>
            <?php else: ?>
                <table class="data-table">
                    <thead><tr><th>Tanggal</th><th>Nama (ID / EN)</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($holidays as $h): ?>
                            <tr>
                                <td><?= e($h['holiday_date']) ?></td>
                                <td><?= e($h['name_id']) ?> / <?= e($h['name_en']) ?></td>
                                <td>
                                    <form method="POST" action="<?= e(url('/admin/support/holidays/' . (int) $h['id'] . '/delete')) ?>">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline btn-sm">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="card" style="margin-bottom:1.25rem;">
            <h2>Pengaturan WhatsApp Customer Service (Selalu Aktif di Semua Halaman)</h2>
            <form method="POST" action="<?= e(url('/admin/support/whatsapp')) ?>">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="waNumber">Nomor WhatsApp Admin</label>
                    <input id="waNumber" type="text" name="whatsapp_number" value="<?= e($waConfig['display_number'] ?? '') ?>" required placeholder="+62 812-3456-7890">
                </div>
                <div class="form-group">
                    <label for="waMsgId">Pesan Otomatis WhatsApp (ID)</label>
                    <input id="waMsgId" type="text" name="message_id" value="<?= e($waConfig['message'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="waMsgEn">Default WhatsApp Message (EN)</label>
                    <input id="waMsgEn" type="text" name="message_en" value="Hello UndangKu Admin, I would like to ask about digital wedding invitations.">
                </div>
                <button type="submit" class="btn btn-primary">Simpan Pengaturan WhatsApp</button>
            </form>
        </div>

        <div class="card">
            <h2>Log Pengiriman Email (50 Terbaru)</h2>
            <?php if ($emailLogs === []): ?>
                <p class="text-muted">Belum ada catatan pengiriman email.</p>
            <?php else: ?>
                <table class="data-table">
                    <thead><tr><th>Waktu</th><th>Penerima</th><th>Subjek</th><th>Mode</th><th>Status</th><th>Keterangan</th></tr></thead>
                    <tbody>
                        <?php foreach ($emailLogs as $log): ?>
                            <tr>
                                <td><?= e($log['created_at']) ?></td>
                                <td><?= e($log['recipient_email']) ?></td>
                                <td><?= e($log['subject']) ?></td>
                                <td><?= e($log['mode']) ?></td>
                                <td><span class="badge-status"><?= e($log['status']) ?></span></td>
                                <td><?= e((string) ($log['error_message'] ?? '-')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>
