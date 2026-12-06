<section class="dash-section">
    <div class="container">
        <div class="section-head">
            <h1><?= current_lang() === 'en' ? 'How to Order' : 'Cara Pemesanan' ?></h1>
            <p><?= current_lang() === 'en' ? 'Follow these steps to create and publish your digital wedding invitation.' : 'Ikuti langkah mudah berikut untuk membuat dan menerbitkan undangan digital Anda.' ?></p>
        </div>

        <?php if (empty($steps)): ?>
            <div class="panel" style="text-align: center; max-width: 720px; margin: 0 auto;">
                <p class="auth-sub" style="margin: 0;">Langkah pemesanan belum ditambahkan oleh admin.</p>
            </div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($steps as $st): ?>
                    <article class="tpl-card">
                        <?php if (!empty($st['image_path'])): ?>
                            <div class="tpl-thumb">
                                <img src="<?= e(url($st['image_path'])) ?>" alt="<?= e($st['title_id']) ?>">
                            </div>
                        <?php endif; ?>
                        <div class="tpl-body">
                            <div class="card-index">LANGKAH <?= (int) $st['step_number'] ?></div>
                            <h3><?= e(current_lang() === 'en' ? $st['title_en'] : $st['title_id']) ?></h3>
                            <p><?= e(current_lang() === 'en' ? $st['description_en'] : $st['description_id']) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
