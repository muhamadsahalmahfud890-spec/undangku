<section class="auth-section">
    <div class="container">
        <div class="auth-card">
            <h1><?= current_lang() === 'en' ? 'Create Account' : 'Daftar Akun Pelanggan' ?></h1>
            <p class="auth-sub">
                <?= current_lang() === 'en'
                    ? 'Register with your email to order and manage digital invitations.'
                    : 'Daftarkan email Anda untuk memesan dan mengelola undangan digital.' ?>
            </p>

            <form method="post" action="<?= e(url('/register')) ?>">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label" for="full_name"><?= current_lang() === 'en' ? 'Full Name' : 'Nama Lengkap' ?></label>
                    <input class="form-control" type="text" id="full_name" name="full_name" value="<?= e(old('full_name')) ?>" required minlength="2">
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email" value="<?= e(old('email')) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone"><?= current_lang() === 'en' ? 'Phone / WhatsApp (Optional)' : 'Nomor HP / WhatsApp (Opsional)' ?></label>
                    <input class="form-control" type="text" id="phone" name="phone" value="<?= e(old('phone')) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" type="password" id="password" name="password" required minlength="8">
                </div>

                <div class="form-group">
                    <label class="form-label" for="password_confirmation"><?= current_lang() === 'en' ? 'Confirm Password' : 'Konfirmasi Password' ?></label>
                    <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" required minlength="8">
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <?= current_lang() === 'en' ? 'Register' : 'Daftar Sekarang' ?>
                </button>
            </form>

            <?php if (!empty($googleAvailable)): ?>
                <div class="auth-divider"><?= current_lang() === 'en' ? 'or' : 'atau' ?></div>
                <a href="<?= e(url('/auth/google')) ?>" class="btn btn-outline btn-block">
                    <?= !empty($googleSimulated)
                        ? 'Google Sign-In (Mode Simulasi Lokal)'
                        : (current_lang() === 'en' ? 'Continue with Google' : 'Masuk dengan Google') ?>
                </a>
            <?php endif; ?>

            <div class="auth-links">
                <a href="<?= e(url('/login')) ?>"><?= current_lang() === 'en' ? 'Already have an account? Login' : 'Sudah punya akun? Masuk' ?></a>
                <a href="<?= e(url('/verify-email')) ?>"><?= current_lang() === 'en' ? 'Verify Email' : 'Verifikasi Email' ?></a>
            </div>
        </div>
    </div>
</section>
