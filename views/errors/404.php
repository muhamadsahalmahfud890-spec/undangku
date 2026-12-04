<section class="error-page">
    <div class="container">
        <div class="error-card">
            <div class="error-code"><?= e(t('errors.404_code')) ?></div>
            <h1><?= e(t('errors.404_title')) ?></h1>
            <p><?= e(t('errors.404_desc')) ?></p>
            <a href="<?= e(url('/')) ?>" class="btn btn-primary"><?= e(t('errors.back_home')) ?></a>
        </div>
    </div>
</section>
