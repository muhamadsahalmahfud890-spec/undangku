<section class="dash-section">
    <div class="container">
        <div class="dash-header" style="margin-bottom: 1.5rem;">
            <div>
                <a href="<?= e(url('/dashboard/invitations')) ?>" class="auth-sub">&larr; Daftar Undangan</a>
                <h1 style="margin-top: 0.25rem;">Perpanjang Masa Aktif: <?= e($invitation['title']) ?></h1>
            </div>
        </div>

        <div class="grid-2">
            <div class="panel">
                <h2>Ajukan Perpanjangan</h2>
                <div class="sub-card" style="margin-bottom: 1rem;">
                    <div><strong>Slug Undangan:</strong> <code>/<?= e($invitation['slug']) ?></code></div>
                    <div><strong>Status Saat Ini:</strong> <span class="badge-status"><?= e($invitation['status']) ?></span></div>
                    <div><strong>Masa Aktif Hingga:</strong> <?= e($invitation['expires_at'] ?? 'Belum ditentukan') ?></div>
                </div>

                <form method="post" action="<?= e(url('/invitations/' . (int) $invitation['id'] . '/renew')) ?>">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label class="form-label" for="package_id">Pilih Paket Perpanjangan</label>
                        <select class="form-control" id="package_id" name="package_id" required>
                            <?php foreach ($packages as $pkg): ?>
                                <option value="<?= (int) $pkg['id'] ?>" <?= ((int) ($invitation['package_id'] ?? 0) === (int) $pkg['id']) ? 'selected' : '' ?>>
                                    <?= e($pkg['name_id']) ?> — IDR <?= e(number_format((float) ($pkg['discount_price'] ?? $pkg['price']), 0, ',', '.')) ?>
                                    (<?= $pkg['duration_days'] !== null ? (int) $pkg['duration_days'] . ' Hari' : '30 Hari' ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="payment_method">Metode Pembayaran Manual</label>
                        <select class="form-control" id="payment_method" name="payment_method">
                            <option value="bank_transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Buat Pesanan Perpanjangan</button>
                </form>
            </div>

            <div class="panel">
                <h2>Status Perpanjangan</h2>
                <?php if (empty($renewalOrders)): ?>
                    <p class="auth-sub">Belum ada riwayat perpanjangan untuk undangan ini.</p>
                <?php else: ?>
                    <div class="stack-list">
                        <?php foreach ($renewalOrders as $ro): ?>
                            <div class="sub-card">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <strong><?= e($ro['order_number']) ?></strong>
                                    <span class="badge-status <?= $ro['status'] === 'paid' ? 'badge-active' : ($ro['status'] === 'expired' ? 'badge-danger' : '') ?>">
                                        <?= e($ro['status']) ?>
                                    </span>
                                </div>
                                <div>Total: IDR <?= e(number_format((float) $ro['total_amount'], 0, ',', '.')) ?></div>
                                <div style="margin-top: 0.45rem;">
                                    <a href="<?= e(url('/orders/' . $ro['order_number'] . '/pay')) ?>" class="btn btn-outline btn-sm">Lihat Pembayaran</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
