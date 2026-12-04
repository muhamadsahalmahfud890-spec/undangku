<section class="error-page">
    <div class="container">
        <div class="error-card">
            <div class="error-code"><?= e(t('errors.500_code')) ?></div>
            <h1><?= e(t('errors.500_title')) ?></h1>
            <p><?= e(t('errors.500_desc')) ?></p>
            <?php if (!empty($debugDetail)): ?>
                <div class="debug-box"><?= e($debugDetail) ?></div>
            <?php endif; ?>
            <a href="<?= e(url('/')) ?>" class="btn btn-primary"><?= e(t('errors.back_home')) ?></a>
        </div>
    </div>
</section>
