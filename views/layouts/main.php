<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? config('app.name', 'UndangKu')) ?></title>
    <?php if (!empty($pageDescription)): ?>
        <meta name="description" content="<?= e($pageDescription) ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="<?= e(url('/')) ?>" class="brand">
                <span class="brand-mark">U</span>
                <span><?= e(config('app.name', 'UndangKu')) ?></span>
            </a>

            <button type="button" id="menuToggle" class="menu-toggle" aria-expanded="false" aria-label="Menu">
                &#9776;
            </button>

            <div id="navWrap" class="nav-wrap">
                <nav class="nav-links" aria-label="Navigasi utama">
                    <a href="<?= e(url('/')) ?>"><?= e(t('nav.home')) ?></a>
                    <a href="<?= e(url('/#architecture')) ?>"><?= e(t('nav.architecture')) ?></a>
                    <a href="<?= e(url('/#status')) ?>"><?= e(t('nav.status')) ?></a>
                    <a href="<?= e(url('/health')) ?>"><?= e(t('nav.health')) ?></a>
                </nav>

                <div class="lang-switch" aria-label="Language switcher">
                    <a href="<?= e(url('/lang/id')) ?>" class="<?= current_lang() === 'id' ? 'active' : '' ?>">ID</a>
                    <a href="<?= e(url('/lang/en')) ?>" class="<?= current_lang() === 'en' ? 'active' : '' ?>">EN</a>
                </div>
            </div>
        </div>
    </header>

    <main>
        <?= $content ?? '' ?>
    </main>

    <footer class="site-footer">
        <div class="container">
            &copy; <?= date('Y') ?> <?= e(t('footer.copyright')) ?>
        </div>
    </footer>

    <script src="<?= e(asset_url('js/app.js')) ?>" defer></script>
</body>
</html>
