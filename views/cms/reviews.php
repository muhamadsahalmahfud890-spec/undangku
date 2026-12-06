<section class="dash-section">
    <div class="container">
        <div class="section-head">
            <h1><?= current_lang() === 'en' ? 'Customer Reviews' : 'Ulasan Pelanggan' ?></h1>
            <p><?= current_lang() === 'en' ? 'Verified reviews from our paying customers.' : 'Testimoni pelanggan yang telah menggunakan layanan undangan digital kami.' ?></p>
        </div>

        <?php if (empty($reviews)): ?>
            <div class="panel" style="text-align: center; max-width: 680px; margin: 0 auto;">
                <p class="auth-sub" style="margin: 0;">Belum ada ulasan yang ditampilkan.</p>
            </div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($reviews as $rv): ?>
                    <article class="card">
                        <div class="card-index">RATING <?= (int) $rv['rating'] ?>/5</div>
                        <h3><?= e($rv['customer_name']) ?></h3>
                        <?php if (!empty($rv['template_name_id'])): ?>
                            <div class="auth-sub" style="margin-bottom: 0.5rem;">Template: <?= e($rv['template_name_id']) ?></div>
                        <?php endif; ?>
                        <p><?= e($rv['comment']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
