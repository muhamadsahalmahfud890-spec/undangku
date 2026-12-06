<section class="dash-section">
    <div class="container">
        <div class="dash-header" style="margin-bottom: 1.5rem;">
            <div>
                <h1>Blog &amp; Panduan Pernikahan</h1>
                <p class="auth-sub" style="margin: 0.25rem 0 0;">Artikel inspirasi dan panduan undangan pernikahan digital.</p>
            </div>
        </div>

        <form method="get" action="<?= e(url('/blog')) ?>" class="catalog-filters panel">
            <input class="form-control" type="search" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Cari judul artikel...">
            <select class="form-control" name="category">
                <option value="">Semua Kategori</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat['slug']) ?>" <?= ($filters['category'] ?? '') === $cat['slug'] ? 'selected' : '' ?>>
                        <?= e(current_lang() === 'en' ? $cat['name_en'] : $cat['name_id']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Cari</button>
        </form>

        <?php if (empty($articles)): ?>
            <div class="panel" style="margin-top: 1.5rem; text-align: center;">
                <p class="auth-sub" style="margin: 0;">Belum ada artikel yang dipublikasikan.</p>
            </div>
        <?php else: ?>
            <div class="grid-3" style="margin-top: 1.5rem;">
                <?php foreach ($articles as $art): ?>
                    <?php
                    $isEn = current_lang() === 'en';
                    $t = ($isEn && !empty($art['title_en'])) ? $art['title_en'] : $art['title_id'];
                    $ex = ($isEn && !empty($art['excerpt_en'])) ? $art['excerpt_en'] : ($art['excerpt_id'] ?? '');
                    ?>
                    <article class="tpl-card">
                        <?php if (!empty($art['thumbnail_url'])): ?>
                            <div class="tpl-thumb">
                                <img src="<?= e(url($art['thumbnail_url'])) ?>" alt="<?= e($t) ?>">
                            </div>
                        <?php endif; ?>
                        <div class="tpl-body">
                            <div class="tpl-meta">
                                <span><?= e($isEn ? $art['category_name_en'] : $art['category_name_id']) ?></span>
                                <span><?= e(substr((string) ($art['published_at'] ?? $art['created_at']), 0, 10)) ?></span>
                            </div>
                            <h3><?= e($t) ?></h3>
                            <p><?= e($ex) ?></p>
                            <a href="<?= e(url('/blog/' . $art['slug'])) ?>" class="btn btn-outline btn-sm">
                                <?= $isEn ? 'Read More' : 'Baca Selengkapnya' ?>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
