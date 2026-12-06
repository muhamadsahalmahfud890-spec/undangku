<section class="dash-section">
    <div class="container">
        <div class="section-head">
            <h1>FAQ — Pertanyaan yang Sering Diajukan</h1>
            <p><?= current_lang() === 'en' ? 'Frequently asked questions about ordering digital invitations.' : 'Informasi umum seputar pemesanan dan pengelolaan undangan digital.' ?></p>
        </div>
        <div class="stack-list" style="max-width: 820px; margin: 0 auto;">
            <?php foreach ($faqs as $faq): ?>
                <article class="panel">
                    <h3 style="margin: 0 0 0.45rem;"><?= e(current_lang() === 'en' ? $faq['q_en'] : $faq['q_id']) ?></h3>
                    <p style="margin: 0; color: var(--text-muted);"><?= e(current_lang() === 'en' ? $faq['a_en'] : $faq['a_id']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
