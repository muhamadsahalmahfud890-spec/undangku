<section class="hero">
    <div class="container">
        <span class="badge"><?= e(t('hero.badge')) ?></span>
        <h1><?= e(t('hero.title')) ?></h1>
        <p><?= e(t('hero.subtitle')) ?></p>
        <div class="hero-actions">
            <button type="button" id="checkHealthBtn" class="btn btn-primary" data-endpoint="<?= e(url('/health')) ?>">
                <?= e(t('hero.cta_primary')) ?>
            </button>
            <a href="<?= e(url('/halaman-tidak-ditemukan')) ?>" class="btn btn-outline">
                <?= e(t('hero.cta_secondary')) ?>
            </a>
        </div>
    </div>
</section>

<section id="architecture" class="section">
    <div class="container">
        <div class="section-head">
            <h2><?= e(t('cards.title')) ?></h2>
            <p><?= e(t('cards.subtitle')) ?></p>
        </div>

        <div class="grid-4">
            <?php $items = (array) t('cards.items', []); ?>
            <?php foreach ($items as $idx => $item): ?>
                <article class="card">
                    <div class="card-index">0<?= (int) ($idx + 1) ?></div>
                    <h3><?= e($item['label'] ?? '') ?></h3>
                    <p><?= e($item['desc'] ?? '') ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section id="status" class="section">
    <div class="container">
        <div class="status-box">
            <div class="section-head">
                <h2><?= e(t('system.title')) ?></h2>
            </div>

            <div class="status-grid">
                <div class="status-item">
                    <div class="status-label"><?= e(t('system.env_label')) ?></div>
                    <div class="status-value"><?= e($appEnv ?? 'local') ?></div>
                </div>
                <div class="status-item">
                    <div class="status-label"><?= e(t('system.php_label')) ?></div>
                    <div class="status-value"><?= e($phpVersion ?? PHP_VERSION) ?></div>
                </div>
                <div class="status-item">
                    <div class="status-label"><?= e(t('system.db_label')) ?></div>
                    <div class="status-value">
                        <?php if (!empty($dbConnected)): ?>
                            <span class="pill pill-ok">&#9679; <?= e(t('system.db_ok')) ?></span>
                        <?php else: ?>
                            <span class="pill pill-err">&#9679; <?= e(t('system.db_fail')) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="status-item">
                    <div class="status-label"><?= e(t('system.lang_label')) ?></div>
                    <div class="status-value"><?= e(strtoupper((string) ($activeLang ?? 'id'))) ?></div>
                </div>
            </div>

            <pre id="healthResult" class="health-result" aria-live="polite"></pre>
        </div>
    </div>
</section>
