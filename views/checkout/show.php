<section class="dash-section">
    <div class="container">
        <div class="dash-header" style="margin-bottom: 1.5rem;">
            <div>
                <a href="<?= e(url('/editor/' . (int) $invitation['id'])) ?>" class="auth-sub">&larr; Kembali ke Editor</a>
                <h1 style="margin-top: 0.25rem;">Ringkasan &amp; Checkout Pesanan</h1>
            </div>
        </div>

        <div class="grid-2">
            <div class="panel">
                <h2>Rincian Undangan &amp; Paket</h2>
                <div class="sub-card" style="margin-bottom: 1rem;">
                    <div><strong>Judul Undangan:</strong> <?= e($invitation['title']) ?></div>
                    <div><strong>Pasangan:</strong> <?= e($invitation['groom_name']) ?> &amp; <?= e($invitation['bride_name']) ?></div>
                    <div><strong>Template:</strong> <?= e($template['name_id']) ?> (Rp <?= e(number_format((float) $template['base_price'], 0, ',', '.')) ?>)</div>
                    <div><strong>Paket:</strong> <?= e($package['name_id']) ?> (Rp <?= e(number_format((float) ($package['discount_price'] ?? $package['price']), 0, ',', '.')) ?>)</div>
                    <div><strong>Durasi Aktif:</strong> <?= $package['duration_days'] !== null ? (int) $package['duration_days'] . ' Hari' : 'Sesuai ketentuan paket' ?></div>
                </div>

                <h3>Penerapan Voucher (Maks. 1 per Pesanan)</h3>
                <form method="get" action="<?= e(url('/checkout/' . (int) $invitation['id'])) ?>" class="search-bar">
                    <input class="form-control" type="text" name="voucher" value="<?= e($voucherCode ?? '') ?>" placeholder="Masukkan kode voucher...">
                    <button type="submit" class="btn btn-outline">Terapkan</button>
                </form>

                <?php if (!empty($voucherCode)): ?>
                    <?php if (!empty($pricing['voucher_result']['ok'])): ?>
                        <div class="alert alert-success"><?= e($pricing['voucher_result']['message']) ?></div>
                    <?php else: ?>
                        <div class="alert alert-error"><?= e($pricing['voucher_result']['message']) ?></div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="panel">
                <h2>Perhitungan Harga (IDR)</h2>
                <div class="sub-card" style="margin-bottom: 1.25rem;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.45rem;">
                        <span>Subtotal</span>
                        <strong>IDR <?= e(number_format((float) $pricing['subtotal'], 0, ',', '.')) ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.45rem; color: var(--ok-text);">
                        <span>Diskon Voucher</span>
                        <strong>- IDR <?= e(number_format((float) $pricing['discount'], 0, ',', '.')) ?></strong>
                    </div>
                    <hr style="border: 0; border-top: 1px solid var(--border); margin: 0.65rem 0;">
                    <div style="display: flex; justify-content: space-between; font-size: 1.2rem;">
                        <strong>Total Bayar</strong>
                        <strong>IDR <?= e(number_format((float) $pricing['total'], 0, ',', '.')) ?></strong>
                    </div>
                </div>

                <form method="post" action="<?= e(url('/checkout/' . (int) $invitation['id'])) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="voucher_code" value="<?= e(!empty($pricing['voucher_result']['ok']) ? $voucherCode : '') ?>">

                    <div class="form-group">
                        <label class="form-label" for="payment_method">Metode Pembayaran Manual</label>
                        <select class="form-control" id="payment_method" name="payment_method" required>
                            <option value="bank_transfer">Transfer Bank Manual</option>
                            <option value="qris">QRIS Manual</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="notes">Catatan (Opsional)</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2"></textarea>
                    </div>

                    <p class="auth-sub" style="margin-bottom: 1rem;">
                        Batas waktu pembayaran adalah <strong>1x24 jam</strong> setelah pesanan dibuat.
                    </p>

                    <button type="submit" class="btn btn-primary btn-block">Buat Pesanan Sekarang</button>
                </form>
            </div>
        </div>
    </div>
</section>
