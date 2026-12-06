<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'cms_pages'; require __DIR__ . '/../_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1>Kelola Konten CMS Website</h1>
            </div>

            <?php
            $sections = [
                'about_us' => 'About Us (Tentang Kami)',
                'terms_conditions' => 'Terms & Conditions (Syarat & Ketentuan)',
                'privacy_policy' => 'Privacy Policy (Kebijakan Privasi)',
            ];
            ?>
            <?php foreach ($sections as $secKey => $secLabel): ?>
                <?php
                $tRow = $contentMap[$secKey]['title'] ?? null;
                $bRow = $contentMap[$secKey]['body'] ?? null;
                ?>
                <div class="panel">
                    <h2><?= e($secLabel) ?></h2>
                    <form method="post" action="<?= e(url('/admin/cms/pages')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="section_key" value="<?= e($secKey) ?>">
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">Judul (Indonesia)</label>
                                <input class="form-control" type="text" name="title_id" value="<?= e($tRow['value_id'] ?? $secLabel) ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Judul (English)</label>
                                <input class="form-control" type="text" name="title_en" value="<?= e($tRow['value_en'] ?? $secLabel) ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Konten (Indonesia)</label>
                                <textarea class="form-control" name="body_id" rows="4" required><?= e($bRow['value_id'] ?? '') ?></textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Konten (English)</label>
                                <textarea class="form-control" name="body_en" rows="4" required><?= e($bRow['value_en'] ?? '') ?></textarea>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Simpan <?= e($secKey) ?></button>
                    </form>
                </div>
            <?php endforeach; ?>

            <div class="grid-2">
                <div class="panel">
                    <h2>Kelola Informasi Kontak</h2>
                    <form method="post" action="<?= e(url('/admin/cms/contacts')) ?>" style="margin-bottom: 1rem;">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label class="form-label">Tipe</label>
                            <select class="form-control" name="contact_type">
                                <option value="whatsapp">WhatsApp</option>
                                <option value="email">Email</option>
                                <option value="phone">Telepon</option>
                                <option value="address">Alamat</option>
                                <option value="social">Sosial Media</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Label (ID)</label>
                            <input class="form-control" type="text" name="label_id" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Label (EN)</label>
                            <input class="form-control" type="text" name="label_en" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Nilai Kontak</label>
                            <input class="form-control" type="text" name="value" required>
                        </div>
                        <input type="hidden" name="is_active" value="1">
                        <button type="submit" class="btn btn-outline btn-sm">+ Tambah Kontak</button>
                    </form>

                    <?php foreach ($contacts as $c): ?>
                        <div class="sub-card" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.5rem;">
                            <div><strong><?= e($c['label_id']) ?>:</strong> <?= e($c['value']) ?></div>
                            <form method="post" action="<?= e(url('/admin/cms/contacts/' . (int) $c['id'] . '/delete')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline btn-sm">Hapus</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="panel">
                    <h2>Kelola Langkah How to Order</h2>
                    <form method="post" action="<?= e(url('/admin/cms/steps')) ?>" enctype="multipart/form-data" style="margin-bottom: 1rem;">
                        <?= csrf_field() ?>
                        <div class="grid-2">
                            <div class="form-group">
                                <label class="form-label">No. Urut Langkah</label>
                                <input class="form-control" type="number" min="1" name="step_number" value="<?= count($steps) + 1 ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Urutan Tampil</label>
                                <input class="form-control" type="number" min="1" name="sort_order" value="<?= count($steps) + 1 ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Judul Langkah (ID)</label>
                            <input class="form-control" type="text" name="title_id" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Judul Langkah (EN)</label>
                            <input class="form-control" type="text" name="title_en" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Deskripsi (ID)</label>
                            <textarea class="form-control" name="description_id" rows="2" required></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Deskripsi (EN)</label>
                            <textarea class="form-control" name="description_en" rows="2" required></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Gambar Langkah (Opsional)</label>
                            <input class="form-control" type="file" name="step_image" accept="image/jpeg,image/png,image/webp">
                        </div>
                        <button type="submit" class="btn btn-outline btn-sm">+ Tambah Langkah</button>
                    </form>

                    <?php foreach ($steps as $st): ?>
                        <div class="sub-card" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.5rem;">
                            <div><strong>#<?= (int) $st['step_number'] ?> <?= e($st['title_id']) ?></strong></div>
                            <form method="post" action="<?= e(url('/admin/cms/steps/' . (int) $st['id'] . '/delete')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline btn-sm">Hapus</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>
