<?php if (!empty($recaptchaConfigured) && !empty($recaptchaSiteKey)): ?>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
<?php endif; ?>
<section class="dash-section">
    <div class="container">
        <div class="section-head">
            <h1><?= current_lang() === 'en' ? 'Contact Us' : 'Hubungi Kami' ?></h1>
            <p><?= current_lang() === 'en' ? 'Reach out to our team using the details below or send us a message.' : 'Hubungi kami melalui kontak berikut atau kirimkan pesan melalui formulir.' ?></p>
        </div>

        <div class="grid-2">
            <div class="panel">
                <h2><?= current_lang() === 'en' ? 'Contact Information' : 'Informasi Kontak' ?></h2>
                <?php if (empty($contacts)): ?>
                    <p class="auth-sub">Informasi kontak belum dikonfigurasi.</p>
                <?php else: ?>
                    <div class="stack-list">
                        <?php foreach ($contacts as $c): ?>
                            <div class="sub-card">
                                <div class="card-index"><?= e(strtoupper((string) $c['contact_type'])) ?></div>
                                <strong><?= e(current_lang() === 'en' ? $c['label_en'] : $c['label_id']) ?></strong>
                                <div><?= e($c['value']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="panel">
                <h2><?= current_lang() === 'en' ? 'Send Message' : 'Kirim Pesan' ?></h2>
                <form method="post" action="<?= e(url('/contact')) ?>">
                    <?= csrf_field() ?>
                    <input type="text" name="website_hp" style="position:absolute;left:-9999px;" tabindex="-1" autocomplete="off">

                    <div class="form-group">
                        <label class="form-label" for="name"><?= current_lang() === 'en' ? 'Full Name' : 'Nama Lengkap' ?></label>
                        <input class="form-control" type="text" id="name" name="name" value="<?= e(old('name')) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="whatsapp">Nomor WhatsApp</label>
                        <input class="form-control" type="text" id="whatsapp" name="whatsapp" value="<?= e(old('whatsapp')) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control" type="email" id="email" name="email" value="<?= e(old('email')) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="message"><?= current_lang() === 'en' ? 'Message' : 'Pesan' ?></label>
                        <textarea class="form-control" id="message" name="message" rows="4" required><?= e(old('message')) ?></textarea>
                    </div>

                    <div class="form-group">
                        <?php if (!empty($recaptchaConfigured) && !empty($recaptchaSiteKey)): ?>
                            <div class="g-recaptcha" data-sitekey="<?= e($recaptchaSiteKey) ?>"></div>
                        <?php else: ?>
                            <label class="form-check" style="background: var(--bg); padding: 0.55rem 0.75rem; border-radius: 8px; border: 1px solid var(--border);">
                                <input type="checkbox" name="recaptcha_sim_check" value="1" required>
                                <span>[Mode Simulasi reCAPTCHA] Saya bukan robot</span>
                            </label>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block"><?= current_lang() === 'en' ? 'Send Message' : 'Kirim Pesan' ?></button>
                </form>
            </div>
        </div>
    </div>
</section>
