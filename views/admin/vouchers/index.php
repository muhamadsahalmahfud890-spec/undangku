<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'vouchers'; require __DIR__ . '/../_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1>Kelola Voucher Diskon</h1>
            </div>

            <div class="panel">
                <h2>Tambah Voucher Baru</h2>
                <form method="post" action="<?= e(url('/admin/vouchers')) ?>">
                    <?= csrf_field() ?>
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label" for="code">Kode Voucher</label>
                            <input class="form-control" type="text" id="code" name="code" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="name">Nama Promo</label>
                            <input class="form-control" type="text" id="name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="discount_type">Jenis Diskon</label>
                            <select class="form-control" id="discount_type" name="discount_type">
                                <option value="fixed">Nominal Tetap (IDR)</option>
                                <option value="percentage">Persentase (%)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="discount_value">Nilai Diskon</label>
                            <input class="form-control" type="number" step="0.01" min="0" id="discount_value" name="discount_value" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="max_discount_amount">Maks. Diskon IDR (untuk %)</label>
                            <input class="form-control" type="number" step="0.01" min="0" id="max_discount_amount" name="max_discount_amount">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="min_order_amount">Min. Transaksi (IDR)</label>
                            <input class="form-control" type="number" step="0.01" min="0" id="min_order_amount" name="min_order_amount" value="0">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="usage_limit">Batas Penggunaan</label>
                            <input class="form-control" type="number" min="1" id="usage_limit" name="usage_limit">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="starts_at">Mulai Berlaku</label>
                            <input class="form-control" type="datetime-local" id="starts_at" name="starts_at">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="ends_at">Berakhir Pada</label>
                            <input class="form-control" type="datetime-local" id="ends_at" name="ends_at">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-check">
                            <input type="checkbox" name="is_active" value="1" checked>
                            <span>Aktif</span>
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary">+ Tambah Voucher</button>
                </form>
            </div>

            <div class="panel">
                <h2>Daftar Voucher</h2>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Tipe &amp; Nilai</th>
                                <th>Terpakai</th>
                                <th>Masa Berlaku</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vouchers as $v): ?>
                                <tr>
                                    <td><code><?= e($v['code']) ?></code></td>
                                    <td>
                                        <?= $v['discount_type'] === 'percentage'
                                            ? e((string) $v['discount_value']) . '%'
                                            : 'IDR ' . e(number_format((float) $v['discount_value'], 0, ',', '.')) ?>
                                    </td>
                                    <td><?= (int) $v['used_count'] ?> / <?= $v['usage_limit'] !== null ? (int) $v['usage_limit'] : '&infin;' ?></td>
                                    <td><?= e($v['starts_at'] ?? '-') ?> s.d. <?= e($v['ends_at'] ?? '-') ?></td>
                                    <td><span class="badge-status <?= (int) $v['is_active'] === 1 ? 'badge-active' : 'badge-danger' ?>"><?= (int) $v['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                                    <td>
                                        <form method="post" action="<?= e(url('/admin/vouchers/' . (int) $v['id'] . '/toggle')) ?>" class="inline-form">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline btn-sm"><?= (int) $v['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                                        </form>
                                        <form method="post" action="<?= e(url('/admin/vouchers/' . (int) $v['id'] . '/delete')) ?>" class="inline-form">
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
