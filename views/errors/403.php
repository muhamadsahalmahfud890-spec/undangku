<section class="error-page">
    <div class="container">
        <div class="error-card">
            <div class="error-code">403</div>
            <h1><?= e($title ?? (current_lang() === 'en' ? 'Access Denied' : 'Akses Ditolak')) ?></h1>
            <p><?= e($message ?? (current_lang() === 'en'
                ? 'Your security token is invalid or you do not have permission to perform this action.'
                : 'Token keamanan tidak valid atau Anda tidak memiliki izin untuk melakukan aksi ini.')) ?></p>
            <a href="<?= e(url('/')) ?>" class="btn btn-primary"><?= e(t('errors.back_home')) ?></a>
        </div>
    </div>
</section>
