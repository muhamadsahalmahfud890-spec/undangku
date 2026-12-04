<section class="auth-section">
    <div class="container">
        <div class="auth-card">
            <h1><?= current_lang() === 'en' ? 'Forgot Password' : 'Lupa Password' ?></h1>
            <p class="auth-sub">
                <?= current_lang() === 'en'
                    ? 'Enter your registered email address to receive a secure password reset link.'
                    : 'Masukkan email terdaftar Anda untuk menerima tautan reset password yang aman.' ?>
            </p>

            <form method="post" action="<?= e(url('/forgot-password')) ?>">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email" value="<?= e(old('email')) ?>" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <?= current_lang() === 'en' ? 'Send Reset Link' : 'Kirim Tautan Reset' ?>
                </button>
            </form>

            <div class="auth-links">
                <a href="<?= e(url('/login')) ?>"><?= current_lang() === 'en' ? 'Back to Login' : 'Kembali ke Login' ?></a>
            </div>
        </div>
    </div>
</section>
