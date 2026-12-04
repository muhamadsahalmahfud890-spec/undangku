<section class="auth-section">
    <div class="container">
        <div class="auth-card">
            <h1><?= current_lang() === 'en' ? 'Reset Password' : 'Atur Ulang Password' ?></h1>
            <p class="auth-sub">
                <?= current_lang() === 'en'
                    ? 'Create a new strong password for your account.'
                    : 'Buat password baru yang kuat untuk akun Anda.' ?>
            </p>

            <form method="post" action="<?= e(url('/reset-password')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= e($token ?? '') ?>">

                <div class="form-group">
                    <label class="form-label" for="password"><?= current_lang() === 'en' ? 'New Password' : 'Password Baru' ?></label>
                    <input class="form-control" type="password" id="password" name="password" required minlength="8">
                </div>

                <div class="form-group">
                    <label class="form-label" for="password_confirmation"><?= current_lang() === 'en' ? 'Confirm New Password' : 'Konfirmasi Password Baru' ?></label>
                    <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" required minlength="8">
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <?= current_lang() === 'en' ? 'Save New Password' : 'Simpan Password Baru' ?>
                </button>
            </form>
        </div>
    </div>
</section>
