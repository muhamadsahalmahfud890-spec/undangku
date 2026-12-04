<section class="auth-section">
    <div class="container">
        <div class="auth-card">
            <h1><?= current_lang() === 'en' ? 'Customer Login' : 'Masuk Pelanggan' ?></h1>
            <p class="auth-sub">
                <?= current_lang() === 'en'
                    ? 'Sign in to access your orders, invitations, and profile.'
                    : 'Masuk untuk mengelola pesanan, undangan digital, dan profil Anda.' ?>
            </p>

            <form method="post" action="<?= e(url('/login')) ?>">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email" value="<?= e(old('email')) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" type="password" id="password" name="password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <?= current_lang() === 'en' ? 'Continue' : 'Masuk' ?>
                </button>
            </form>

            <?php if (!empty($googleAvailable)): ?>
                <div class="auth-divider"><?= current_lang() === 'en' ? 'or' : 'atau' ?></div>
                <a href="<?= e(url('/auth/google')) ?>" class="btn btn-outline btn-block">
                    <?= !empty($googleSimulated)
                        ? 'Google Sign-In (Mode Simulasi Lokal)'
                        : (current_lang() === 'en' ? 'Sign in with Google' : 'Masuk dengan Google') ?>
                </a>
            <?php endif; ?>

            <div class="auth-links">
                <a href="<?= e(url('/forgot-password')) ?>"><?= current_lang() === 'en' ? 'Forgot password?' : 'Lupa password?' ?></a>
                <a href="<?= e(url('/register')) ?>"><?= current_lang() === 'en' ? 'Create account' : 'Daftar akun baru' ?></a>
            </div>
        </div>
    </div>
</section>
