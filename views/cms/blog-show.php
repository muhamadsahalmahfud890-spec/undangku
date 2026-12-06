<?php
$isEn = current_lang() === 'en';
$title = ($isEn && !empty($article['title_en'])) ? $article['title_en'] : $article['title_id'];
$content = ($isEn && !empty($article['content_en'])) ? $article['content_en'] : $article['content_id'];
?>
<section class="dash-section">
    <div class="container">
        <article class="panel" style="max-width: 820px; margin: 0 auto;">
            <div style="margin-bottom: 1rem;">
                <a href="<?= e(url('/blog')) ?>" class="auth-sub">&larr; <?= $isEn ? 'Back to Blog' : 'Kembali ke Blog' ?></a>
            </div>
            <span class="badge-status"><?= e($isEn ? $article['category_name_en'] : $article['category_name_id']) ?></span>
            <h1 style="font-family: Georgia, serif; font-weight: 500; margin: 0.65rem 0;"><?= e($title) ?></h1>
            <div class="auth-sub" style="margin-bottom: 1.25rem;">
                <?= e(substr((string) ($article['published_at'] ?? $article['created_at']), 0, 10)) ?>
            </div>
            <?php if (!empty($article['thumbnail_url'])): ?>
                <div style="margin-bottom: 1.5rem;">
                    <img src="<?= e(url($article['thumbnail_url'])) ?>" alt="<?= e($title) ?>" style="width: 100%; max-height: 380px; object-fit: cover; border-radius: 10px;">
                </div>
            <?php endif; ?>
            <div style="line-height: 1.8; white-space: pre-line;"><?= e($content) ?></div>
        </article>
    </div>
</section>
