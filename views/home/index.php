<section class="hero">
    <div class="container">
        <span class="badge"><?= current_lang() === 'en' ? 'Digital Wedding Invitations' : 'Undangan Pernikahan Digital' ?></span>
        <h1><?= current_lang() === 'en'
            ? 'Modern, Elegant & Effortless Website Wedding Invitations'
            : 'Undangan Pernikahan Berbasis Website yang Elegan & Praktis' ?></h1>
        <p><?= current_lang() === 'en'
            ? 'Explore curated wedding website templates, preview interactive demos, and choose a package tailored to your celebration.'
            : 'Jelajahi koleksi template undangan website modern minimalis, coba demo interaktif, dan pilih paket sesuai kebutuhan acara Anda.' ?></p>
        <div class="hero-actions">
            <a href="<?= e(url('/templates')) ?>" class="btn btn-primary">
                <?= current_lang() === 'en' ? 'Explore Templates' : 'Lihat Katalog Template' ?>
            </a>
            <a href="<?= e(url('/packages')) ?>" class="btn btn-outline">
                <?= current_lang() === 'en' ? 'View Packages' : 'Pilih Paket Undangan' ?>
            </a>
        </div>
    </div>
</section>

<?php if (!empty($categories)): ?>
<section class="section" style="padding-top: 0;">
    <div class="container" style="text-align: center;">
        <div class="pill-row">
            <?php foreach ($categories as $cat): ?>
                <a href="<?= e(url('/templates?category=' . urlencode((string) $cat['slug']))) ?>" class="cat-pill">
                    <?= e(current_lang() === 'en' ? $cat['name_en'] : $cat['name_id']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2><?= current_lang() === 'en' ? 'Latest Website Templates' : 'Template Undangan Terbaru' ?></h2>
            <p><?= current_lang() === 'en'
                ? 'All active templates are available to order with interactive live previews.'
                : 'Seluruh template aktif tersedia untuk dipesan tanpa batas kuota beserta demo interaktif.' ?></p>
        </div>

        <?php if (empty($templates)): ?>
            <p style="text-align: center; color: var(--text-muted);">
                <?= current_lang() === 'en' ? 'No active templates available yet.' : 'Belum ada template aktif.' ?>
            </p>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($templates as $tpl): ?>
                    <article class="tpl-card">
                        <div class="tpl-thumb">
                            <?php if (!empty($tpl['thumbnail_url'])): ?>
                                <img src="<?= e($tpl['thumbnail_url']) ?>" alt="<?= e($tpl['name_id']) ?>">
                            <?php else: ?>
                                <div class="tpl-placeholder"><?= e($tpl['code']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="tpl-body">
                            <div class="tpl-meta">
                                <span><?= e(current_lang() === 'en' ? $tpl['category_name_en'] : $tpl['category_name_id']) ?></span>
                                <strong>Rp <?= e(number_format((float) ($tpl['base_price'] ?? 0), 0, ',', '.')) ?></strong>
                            </div>
                            <h3><?= e(current_lang() === 'en' ? $tpl['name_en'] : $tpl['name_id']) ?></h3>
                            <p><?= e(current_lang() === 'en' ? ($tpl['description_en'] ?? '') : ($tpl['description_id'] ?? '')) ?></p>
                            <div class="tpl-actions">
                                <a href="<?= e(url('/templates/' . $tpl['slug'])) ?>" class="btn btn-outline btn-sm">
                                    <?= current_lang() === 'en' ? 'Details' : 'Detail' ?>
                                </a>
                                <a href="<?= e(url('/templates/' . $tpl['slug'] . '/demo')) ?>" class="btn btn-primary btn-sm" target="_blank" rel="noopener">
                                    Demo
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <div style="text-align: center; margin-top: 2rem;">
                <a href="<?= e(url('/templates')) ?>" class="btn btn-outline">
                    <?= current_lang() === 'en' ? 'Browse All Templates' : 'Lihat Semua Template' ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if (!empty($packages)): ?>
<section class="section">
    <div class="container">
        <div class="section-head">
            <h2><?= current_lang() === 'en' ? 'Invitation Packages' : 'Pilihan Paket Undangan' ?></h2>
            <p><?= current_lang() === 'en'
                ? 'Transparent features and pricing tailored to your event.'
                : 'Informasi harga, durasi aktif, dan fasilitas paket yang transparan.' ?></p>
        </div>
        <div class="grid-3">
            <?php foreach ($packages as $pkg): ?>
                <article class="card">
                    <div class="card-index"><?= e($pkg['code']) ?></div>
                    <h3><?= e(current_lang() === 'en' ? $pkg['name_en'] : $pkg['name_id']) ?></h3>
                    <div class="pkg-price">
                        Rp <?= e(number_format((float) ($pkg['discount_price'] ?? $pkg['price']), 0, ',', '.')) ?>
                    </div>
                    <p style="margin-bottom: 1rem;"><?= e(current_lang() === 'en' ? ($pkg['description_en'] ?? '') : ($pkg['description_id'] ?? '')) ?></p>
                    <a href="<?= e(url('/packages?selected=' . urlencode((string) $pkg['code']))) ?>" class="btn btn-outline btn-sm">
                        <?= current_lang() === 'en' ? 'Select Package' : 'Pilih Paket' ?>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
