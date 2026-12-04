<section class="auth-section">
    <div class="container">
        <div class="auth-card">
            <h1><?= current_lang() === 'en' ? 'Email Verification' : 'Verifikasi Email' ?></h1>
            <p class="auth-sub">
                <?= current_lang() === 'en'
                    ? 'Click the verification link sent to your email, or request a new link below.'
                    : 'Klik tautan verifikasi yang telah dikirim ke email Anda, atau kirim ulang tautan verifikasi di bawah ini.' ?>
            </p>

            <form method="post" action="<?= e(url('/verify-email/resend')) ?>">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email" value="<?= e($pendingEmail ?? old('email')) ?>" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <?= current_lang() === 'en' ? 'Resend Verification Email' : 'Kirim Ulang Email Verifikasi' ?>
                </button>
            </form>

            <div class="auth-links">
                <a href="<?= e(url('/login')) ?>"><?= current_lang() === 'en' ? 'Back to Login' : 'Kembali ke Login' ?></a>
            </div>
        </div>
    </div>
</section>
