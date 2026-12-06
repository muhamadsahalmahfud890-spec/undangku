<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'reviews'; require __DIR__ . '/_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1><?= current_lang() === 'en' ? 'My Reviews' : 'Ulasan Pelanggan' ?></h1>
            </div>

            <div class="panel">
                <h2>Tulis Ulasan</h2>
                <?php if (empty($paidOrders)): ?>
                    <p class="auth-sub">Hanya pelanggan dengan pesanan berbayar (status <code>paid</code>) yang dapat memberikan review.</p>
                <?php else: ?>
                    <form method="post" action="<?= e(url('/dashboard/reviews')) ?>">
                        <?= csrf_field() ?>
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label" for="order_id">Pilih Pesanan Berbayar</label>
                                <select class="form-control" id="order_id" name="order_id" required>
                                    <?php foreach ($paidOrders as $po): ?>
                                        <option value="<?= (int) $po['id'] ?>">
                                            <?= e($po['order_number']) ?> — <?= e($po['template_name_id'] ?? 'Template') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="rating">Rating (1–5)</label>
                                <select class="form-control" id="rating" name="rating" required>
                                    <option value="5">5 — Sangat Memuaskan</option>
                                    <option value="4">4 — Memuaskan</option>
                                    <option value="3">3 — Cukup</option>
                                    <option value="2">2 — Kurang</option>
                                    <option value="1">1 — Buruk</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="comment">Ulasan Anda</label>
                            <textarea class="form-control" id="comment" name="comment" rows="3" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Kirim Review</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="panel">
                <h2>Riwayat Ulasan Saya</h2>
                <?php if (empty($myReviews)): ?>
                    <p class="auth-sub">Belum ada ulasan yang dikirim.</p>
                <?php else: ?>
                    <div class="stack-list">
                        <?php foreach ($myReviews as $rv): ?>
                            <div class="sub-card">
                                <div style="display: flex; justify-content: space-between;">
                                    <strong><?= e($rv['order_number'] ?? '-') ?> • Rating <?= (int) $rv['rating'] ?>/5</strong>
                                    <span class="badge-status <?= (int) $rv['is_published'] === 1 ? 'badge-active' : '' ?>">
                                        <?= (int) $rv['is_published'] === 1 ? 'Disetujui & Tampil Publik' : 'Menunggu Moderasi' ?>
                                    </span>
                                </div>
                                <p style="margin: 0.4rem 0 0;"><?= e($rv['comment']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
