<?php
use Core\Flash;
use Models\AnnouncementBanner;
$flashGroups = Flash::pullAll();
$activeBanner = (new AnnouncementBanner())->findCurrentActive();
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
    <?php if ($activeBanner !== null): ?>
        <div class="announcement-bar" role="region" aria-label="Pengumuman">
            <div class="container">
                <strong><?= e(current_lang() === 'en' ? $activeBanner['title_en'] : $activeBanner['title_id']) ?>:</strong>
                <span><?= e(current_lang() === 'en' ? $activeBanner['content_en'] : $activeBanner['content_id']) ?></span>
            </div>
        </div>
    <?php endif; ?>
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
                    <a href="<?= e(url('/templates')) ?>"><?= current_lang() === 'en' ? 'Templates' : 'Katalog' ?></a>
                    <a href="<?= e(url('/packages')) ?>"><?= current_lang() === 'en' ? 'Packages' : 'Paket' ?></a>
                    <a href="<?= e(url('/blog')) ?>">Blog</a>
                    <a href="<?= e(url('/how-to-order')) ?>"><?= current_lang() === 'en' ? 'How to Order' : 'Cara Pesan' ?></a>
                    <?php if (is_admin_logged_in()): ?>
                        <a href="<?= e(url('/admin/dashboard')) ?>"><?= current_lang() === 'en' ? 'Admin Panel' : 'Panel Admin' ?></a>
                    <?php elseif (is_customer_logged_in()): ?>
                        <a href="<?= e(url('/dashboard')) ?>">Dashboard</a>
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
            <div class="footer-links">
                <a href="<?= e(url('/about')) ?>"><?= current_lang() === 'en' ? 'About Us' : 'Tentang Kami' ?></a>
                <a href="<?= e(url('/how-to-order')) ?>"><?= current_lang() === 'en' ? 'How to Order' : 'Cara Pesan' ?></a>
                <a href="<?= e(url('/reviews')) ?>"><?= current_lang() === 'en' ? 'Reviews' : 'Ulasan' ?></a>
                <a href="<?= e(url('/faq')) ?>">FAQ</a>
                <a href="<?= e(url('/contact')) ?>"><?= current_lang() === 'en' ? 'Contact Us' : 'Hubungi Kami' ?></a>
                <a href="<?= e(url('/terms')) ?>"><?= current_lang() === 'en' ? 'Terms' : 'Syarat & Ketentuan' ?></a>
                <a href="<?= e(url('/privacy')) ?>"><?= current_lang() === 'en' ? 'Privacy Policy' : 'Privasi' ?></a>
            </div>
            <div>&copy; <?= date('Y') ?> <?= e(t('footer.copyright')) ?></div>
        </div>
    </footer>

    <?php
    $supportSvc = new \Services\SupportScheduleService();
    $waSupport = $supportSvc->getWhatsappConfig(current_lang());
    $csStatus = $supportSvc->getStatus();
    $reqUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $isAdminArea = str_contains($reqUri, '/admin');
    ?>
    <div class="support-floating-dock" aria-label="Layanan Pelanggan">
        <a href="<?= e($waSupport['url']) ?>" target="_blank" rel="noopener noreferrer" class="wa-float-btn" title="Chat WhatsApp">
            WhatsApp CS
        </a>
        <?php if (!$isAdminArea): ?>
            <button type="button" id="lcToggleBtn" class="lc-float-btn" data-online="<?= $csStatus['is_online'] ? '1' : '0' ?>">
                Live Chat (<?= e(current_lang() === 'en' ? $csStatus['status_label_en'] : $csStatus['status_label_id']) ?>)
            </button>
        <?php endif; ?>
    </div>

    <?php if (!$isAdminArea): ?>
        <section id="lcWidget" class="lc-widget" hidden aria-label="Live Chat Customer Service"
                 data-base-url="<?= e(url('/')) ?>"
                 data-csrf="<?= e(\Core\Csrf::token()) ?>"
                 data-logged-in="<?= !empty($_SESSION['auth_user_id']) ? '1' : '0' ?>"
                 data-lang="<?= e(current_lang()) ?>">
            <header class="lc-widget-head">
                <div>
                    <strong><?= current_lang() === 'en' ? 'Customer Service Live Chat' : 'Live Chat Customer Service' ?></strong>
                    <div id="lcStatusText" class="lc-status-sub">
                        <?= e(current_lang() === 'en' ? $csStatus['detail_en'] : $csStatus['detail_id']) ?>
                    </div>
                </div>
                <button type="button" id="lcMinimizeBtn" class="lc-min-btn" aria-label="Tutup">&times;</button>
            </header>
            <div class="lc-widget-body">
                <div class="lc-history-bar">
                    <label for="lcConvSelect" style="font-size:0.78rem;">Riwayat 30 Hari:</label>
                    <select id="lcConvSelect" class="lc-conv-select">
                        <option value="0">+ Percakapan Baru</option>
                    </select>
                </div>
                <div id="lcMessages" class="lc-messages"></div>
                <div id="lcOfflineNotice" class="lc-offline-box" <?= $csStatus['is_online'] ? 'hidden' : '' ?>>
                    <p id="lcOfflineText"><?= e(current_lang() === 'en' ? $csStatus['detail_en'] : $csStatus['detail_id']) ?></p>
                    <a href="<?= e($waSupport['url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">Hubungi via WhatsApp</a>
                </div>
                <form id="lcForm" class="lc-form" <?= !$csStatus['is_online'] ? 'hidden' : '' ?>>
                    <?php if (empty($_SESSION['auth_user_id'])): ?>
                        <div class="lc-guest-fields" id="lcGuestFields">
                            <input type="text" id="lcGuestName" placeholder="Nama Anda" maxlength="100">
                            <input type="email" id="lcGuestEmail" placeholder="Email (opsional)" maxlength="150">
                        </div>
                    <?php endif; ?>
                    <div class="lc-input-row">
                        <input type="text" id="lcMessageInput" placeholder="Tulis pesan..." maxlength="2000" required>
                        <button type="submit" class="btn btn-primary btn-sm">Kirim</button>
                    </div>
                    <div class="lc-actions-row">
                        <button type="button" id="lcEndBtn" class="btn btn-outline btn-sm" hidden>Akhiri Percakapan</button>
                        <button type="button" id="lcReopenBtn" class="btn btn-outline btn-sm" hidden>Buka Kembali</button>
                    </div>
                </form>
            </div>
        </section>
        <script src="<?= e(asset_url('js/live-chat.js')) ?>" defer></script>
    <?php endif; ?>

    <script src="<?= e(asset_url('js/app.js')) ?>" defer></script>
</body>
</html>
