<?php
$isActive = ($template['status'] ?? '') === 'active';
$tplName = current_lang() === 'en' ? $template['name_en'] : $template['name_id'];
$tplDesc = current_lang() === 'en' ? ($template['description_en'] ?? '') : ($template['description_id'] ?? '');
$catName = current_lang() === 'en' ? $template['category_name_en'] : $template['category_name_id'];
?>
<section class="dash-section">
    <div class="container">
        <div style="margin-bottom: 1rem;">
            <a href="<?= e(url('/templates')) ?>" class="auth-sub">&larr; <?= current_lang() === 'en' ? 'Back to Catalog' : 'Kembali ke Katalog' ?></a>
        </div>

        <div class="grid-2">
            <div class="panel">
                <div class="tpl-detail-cover">
                    <?php if (!empty($template['thumbnail_url'])): ?>
                        <img src="<?= e($template['thumbnail_url']) ?>" alt="<?= e($tplName) ?>">
                    <?php else: ?>
                        <div class="tpl-placeholder" style="min-height: 260px;"><?= e($template['code']) ?></div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($previews)): ?>
                    <div class="preview-strip">
                        <?php foreach ($previews as $pv): ?>
                            <figure class="preview-item">
                                <img src="<?= e($pv['image_path']) ?>" alt="<?= e($pv['caption'] ?? $tplName) ?>">
                                <?php if (!empty($pv['caption'])): ?>
                                    <figcaption><?= e($pv['caption']) ?></figcaption>
                                <?php endif; ?>
                            </figure>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="panel">
                <div class="tpl-meta" style="margin-bottom: 0.5rem;">
                    <span><?= e($catName) ?></span>
                    <span class="badge-status <?= $isActive ? 'badge-active' : 'badge-danger' ?>">
                        <?= $isActive
                            ? (current_lang() === 'en' ? 'Available to Order' : 'Aktif & Dapat Dipesan')
                            : (current_lang() === 'en' ? 'Inactive (Unavailable)' : 'Nonaktif (Tidak Dapat Dipesan)') ?>
                    </span>
                </div>

                <h1 style="font-family: Georgia, serif; font-weight: 500; margin: 0 0 0.5rem;"><?= e($tplName) ?></h1>
                <div class="pkg-price" style="margin-bottom: 1rem;">
                    Rp <?= e(number_format((float) ($template['base_price'] ?? 0), 0, ',', '.')) ?>
                </div>
                <p style="color: var(--text-muted);"><?= e($tplDesc) ?></p>

                <?php if (!empty($tags)): ?>
                    <div class="tag-list" style="margin: 1rem 0;">
                        <?php foreach ($tags as $tag): ?>
                            <span class="tag-label"><?= e(current_lang() === 'en' ? $tag['name_en'] : $tag['name_id']) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="hero-actions" style="justify-content: flex-start; margin-top: 1.5rem;">
                    <?php if ($isActive): ?>
                        <a href="<?= e(url('/templates/' . $template['slug'] . '/demo')) ?>" class="btn btn-primary" target="_blank" rel="noopener">
                            <?= current_lang() === 'en' ? 'Open Interactive Demo' : 'Lihat Demo Interaktif' ?>
                        </a>
                        <?php if (is_customer_logged_in()): ?>
                            <form method="post" action="<?= e(url('/editor/create')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="template_id" value="<?= (int) $template['id'] ?>">
                                <button type="submit" class="btn btn-outline">
                                    <?= current_lang() === 'en' ? 'Create Invitation Draft' : 'Buat Undangan (Editor)' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                        <a href="<?= e(url('/packages?template=' . urlencode((string) $template['slug']))) ?>" class="btn btn-outline">
                            <?= current_lang() === 'en' ? 'Choose Package' : 'Pilih Paket' ?>
                        </a>
                        <?php if (is_customer_logged_in()): ?>
                            <form method="post" action="<?= e(url('/favorites/' . (int) $template['id'] . '/toggle')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline">
                                    <?= !empty($isFavorited) ? '&#9829; Hapus Favorit' : '&#9825; Simpan Favorit' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="alert alert-warning" style="width: 100%;">
                            <?= current_lang() === 'en'
                                ? 'This template is currently inactive and cannot be ordered.'
                                : 'Template ini sedang nonaktif dan tidak dapat dipesan.' ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>
