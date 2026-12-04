<section class="dash-section">
    <div class="container">
        <div class="dash-header" style="margin-bottom: 1.5rem;">
            <div>
                <h1><?= current_lang() === 'en' ? 'Website Invitation Catalog' : 'Katalog Template Undangan' ?></h1>
                <p class="auth-sub" style="margin: 0.25rem 0 0;">
                    <?= current_lang() === 'en'
                        ? 'All active website templates can be ordered without quota limits.'
                        : 'Seluruh template undangan berbasis website dan dapat dipesan tanpa batas kuota.' ?>
                </p>
            </div>
            <a href="<?= e(url('/packages')) ?>" class="btn btn-outline">
                <?= current_lang() === 'en' ? 'View Packages' : 'Lihat Paket' ?>
            </a>
        </div>

        <form method="get" action="<?= e(url('/templates')) ?>" class="catalog-filters panel">
            <input class="form-control" type="search" name="q" value="<?= e($filters['q'] ?? '') ?>"
                   placeholder="<?= current_lang() === 'en' ? 'Search template name...' : 'Cari nama template...' ?>">

            <select class="form-control" name="category" aria-label="Kategori">
                <option value=""><?= current_lang() === 'en' ? 'All Categories' : 'Semua Kategori' ?></option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat['slug']) ?>" <?= ($filters['category'] ?? '') === $cat['slug'] ? 'selected' : '' ?>>
                        <?= e(current_lang() === 'en' ? $cat['name_en'] : $cat['name_id']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select class="form-control" name="sort" aria-label="Urutkan">
                <option value="newest" <?= ($filters['sort'] ?? 'newest') === 'newest' ? 'selected' : '' ?>>
                    <?= current_lang() === 'en' ? 'Newest' : 'Terbaru' ?>
                </option>
                <option value="price_asc" <?= ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' ?>>
                    <?= current_lang() === 'en' ? 'Price: Low to High' : 'Harga: Termurah ke Termahal' ?>
                </option>
                <option value="price_desc" <?= ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' ?>>
                    <?= current_lang() === 'en' ? 'Price: High to Low' : 'Harga: Termahal ke Termurah' ?>
                </option>
            </select>

            <button type="submit" class="btn btn-primary"><?= current_lang() === 'en' ? 'Apply' : 'Terapkan' ?></button>
        </form>

        <?php if (empty($templates)): ?>
            <div class="panel" style="text-align: center; margin-top: 1.5rem;">
                <p class="auth-sub" style="margin: 0;">
                    <?= current_lang() === 'en' ? 'No templates match your search.' : 'Tidak ada template yang sesuai pencarian Anda.' ?>
                </p>
            </div>
        <?php else: ?>
            <div class="grid-3" style="margin-top: 1.5rem;">
                <?php foreach ($templates as $tpl): ?>
                    <?php $isFav = in_array((int) $tpl['id'], $favoriteIds ?? [], true); ?>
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

                            <?php if (!empty($tpl['tags'])): ?>
                                <div class="tag-list">
                                    <?php foreach ($tpl['tags'] as $tag): ?>
                                        <span class="tag-label"><?= e(current_lang() === 'en' ? $tag['name_en'] : $tag['name_id']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div class="tpl-actions">
                                <a href="<?= e(url('/templates/' . $tpl['slug'])) ?>" class="btn btn-outline btn-sm">
                                    <?= current_lang() === 'en' ? 'Details' : 'Detail' ?>
                                </a>
                                <a href="<?= e(url('/templates/' . $tpl['slug'] . '/demo')) ?>" class="btn btn-primary btn-sm" target="_blank" rel="noopener">
                                    Demo
                                </a>
                                <?php if (is_customer_logged_in()): ?>
                                    <form method="post" action="<?= e(url('/favorites/' . (int) $tpl['id'] . '/toggle')) ?>" class="inline-form">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline btn-sm">
                                            <?= $isFav ? '&#9829; Favorit' : '&#9825; Simpan' ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
