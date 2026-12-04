<?php
use Core\Flash;
$flashGroups = Flash::pullAll();
$devMail = (
    (bool) config('app.debug', false)
    && (string) config('app.env', 'production') !== 'production'
    && !empty($_SESSION['_dev_mail_preview'])
    && is_array($_SESSION['_dev_mail_preview'])
) ? $_SESSION['_dev_mail_preview'] : null;
unset($_SESSION['_dev_mail_preview']);
?>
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
                    <?php if (is_admin_logged_in()): ?>
                        <a href="<?= e(url('/admin/dashboard')) ?>"><?= current_lang() === 'en' ? 'Admin Panel' : 'Panel Admin' ?></a>
                    <?php elseif (is_customer_logged_in()): ?>
                        <a href="<?= e(url('/dashboard')) ?>">Dashboard</a>
                        <a href="<?= e(url('/dashboard/orders')) ?>"><?= current_lang() === 'en' ? 'Orders' : 'Pesanan' ?></a>
                        <a href="<?= e(url('/dashboard/invitations')) ?>"><?= current_lang() === 'en' ? 'Invitations' : 'Undangan' ?></a>
                    <?php else: ?>
                        <a href="<?= e(url('/login')) ?>"><?= current_lang() === 'en' ? 'Login' : 'Masuk' ?></a>
                        <a href="<?= e(url('/register')) ?>"><?= current_lang() === 'en' ? 'Register' : 'Daftar' ?></a>
                    <?php endif; ?>
                </nav>

                <div class="header-actions">
                    <?php if (is_admin_logged_in()): ?>
                        <form method="post" action="<?= e(url('/admin/logout')) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn-link"><?= current_lang() === 'en' ? 'Logout Admin' : 'Keluar Admin' ?></button>
                        </form>
                    <?php elseif (is_customer_logged_in()): ?>
                        <form method="post" action="<?= e(url('/logout')) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn-link"><?= current_lang() === 'en' ? 'Logout' : 'Keluar' ?></button>
                        </form>
                    <?php endif; ?>

                    <div class="lang-switch" aria-label="Language switcher">
                        <a href="<?= e(url('/lang/id')) ?>" class="<?= current_lang() === 'id' ? 'active' : '' ?>">ID</a>
                        <a href="<?= e(url('/lang/en')) ?>" class="<?= current_lang() === 'en' ? 'active' : '' ?>">EN</a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main>
        <?php if ($flashGroups !== [] || $devMail !== null): ?>
            <div class="container flash-stack">
                <?php foreach ($flashGroups as $type => $messages): ?>
                    <?php foreach ((array) $messages as $msg): ?>
                        <div class="alert alert-<?= e($type) ?>" role="alert"><?= e($msg) ?></div>
                    <?php endforeach; ?>
                <?php endforeach; ?>

                <?php if ($devMail !== null): ?>
                    <div class="alert alert-sim" role="status">
                        <strong>[MODE SIMULASI EMAIL — Lokal Debug]</strong>
                        <div>Kepada: <code><?= e($devMail['to']) ?></code> | Subjek: <?= e($devMail['subject']) ?></div>
                        <pre class="sim-mail-body"><?= e($devMail['body']) ?></pre>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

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
