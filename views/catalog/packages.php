<section class="dash-section">
    <div class="container">
        <div class="section-head">
            <h1><?= current_lang() === 'en' ? 'Choose Your Invitation Package' : 'Pemilihan Paket Undangan' ?></h1>
            <p><?= current_lang() === 'en'
                ? 'Select the package that matches your invitation needs.'
                : 'Pilih paket dengan informasi harga, masa aktif, dan daftar fasilitas yang jelas.' ?></p>
        </div>

        <?php if (!empty($selectedTemplate)): ?>
            <div class="alert alert-info" style="margin-bottom: 1.5rem;">
                Template terpilih: <strong><?= e($selectedTemplate['name_id']) ?></strong>
                (Rp <?= e(number_format((float) $selectedTemplate['base_price'], 0, ',', '.')) ?>)
            </div>
        <?php endif; ?>

        <?php if (empty($packages)): ?>
            <div class="panel" style="text-align: center;">
                <p class="auth-sub" style="margin: 0;">Belum ada paket aktif tersedia.</p>
            </div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($packages as $pkg): ?>
                    <?php $isSelected = ($selectedCode ?? '') === $pkg['code']; ?>
                    <article class="card <?= $isSelected ? 'pkg-selected' : '' ?>">
                        <div class="tpl-meta" style="margin-bottom: 0.5rem;">
                            <span class="card-index" style="margin: 0;"><?= e($pkg['code']) ?></span>
                            <?php if ((int) ($pkg['is_recommended'] ?? 0) === 1): ?>
                                <span class="badge-status badge-active">Rekomendasi</span>
                            <?php endif; ?>
                        </div>

                        <h2 style="font-family: Georgia, serif; font-weight: 500; margin: 0 0 0.5rem;">
                            <?= e(current_lang() === 'en' ? $pkg['name_en'] : $pkg['name_id']) ?>
                        </h2>

                        <div class="pkg-price">
                            <?php if ($pkg['discount_price'] !== null): ?>
                                <small class="pkg-strike">Rp <?= e(number_format((float) $pkg['price'], 0, ',', '.')) ?></small>
                                <span>Rp <?= e(number_format((float) $pkg['discount_price'], 0, ',', '.')) ?></span>
                            <?php else: ?>
                                <span>Rp <?= e(number_format((float) $pkg['price'], 0, ',', '.')) ?></span>
                            <?php endif; ?>
                        </div>

                        <p style="margin: 0.5rem 0 1rem;"><?= e(current_lang() === 'en' ? ($pkg['description_en'] ?? '') : ($pkg['description_id'] ?? '')) ?></p>

                        <ul class="pkg-feature-list">
                            <li>
                                Durasi Aktif:
                                <strong><?= $pkg['duration_days'] !== null ? (int) $pkg['duration_days'] . ' Hari' : 'Sesuai ketentuan paket' ?></strong>
                            </li>
                            <li>Maks. Undangan: <strong><?= (int) $pkg['max_invitations'] ?></strong></li>
                            <li>Maks. Foto Galeri: <strong><?= (int) $pkg['max_photos'] ?></strong></li>
                            <?php foreach ((array) ($pkg['features'] ?? []) as $feat): ?>
                                <li>
                                    <?= (int) $feat['is_included'] === 1 ? '&#10003;' : '&#10007;' ?>
                                    <?= e(current_lang() === 'en' ? $feat['label_en'] : $feat['label_id']) ?>
                                    <?php if (!empty($feat['feature_value'])): ?>
                                        (<strong><?= e($feat['feature_value']) ?></strong>)
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <div style="margin-top: 1.25rem;">
                            <a href="<?= e(url('/packages?selected=' . urlencode((string) $pkg['code']) . (!empty($selectedTemplate) ? '&template=' . urlencode((string) $selectedTemplate['slug']) : ''))) ?>"
                               class="btn <?= $isSelected ? 'btn-primary' : 'btn-outline' ?> btn-block">
                                <?= $isSelected
                                    ? (current_lang() === 'en' ? 'Package Selected' : 'Paket Terpilih')
                                    : (current_lang() === 'en' ? 'Select Package' : 'Pilih Paket Ini') ?>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
