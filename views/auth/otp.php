<section class="auth-section">
    <div class="container">
        <div class="auth-card">
            <h1><?= !empty($isAdmin) ? 'Verifikasi OTP Admin' : (current_lang() === 'en' ? 'Two-Factor OTP Verification' : 'Verifikasi OTP Dua Faktor') ?></h1>
            <p class="auth-sub">
                <?= current_lang() === 'en'
                    ? 'Enter the 6-digit OTP code sent to'
                    : 'Masukkan kode OTP 6 digit yang dikirim ke' ?>
                <strong><?= e($email ?? '') ?></strong>.
            </p>

            <form method="post" action="<?= e($verifyAction ?? url('/login/otp')) ?>">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label" for="otp"><?= current_lang() === 'en' ? '6-Digit OTP Code' : 'Kode OTP (6 Digit)' ?></label>
                    <input class="form-control" type="text" id="otp" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <?= current_lang() === 'en' ? 'Verify OTP' : 'Verifikasi & Masuk' ?>
                </button>
            </form>

            <form method="post" action="<?= e($resendAction ?? url('/login/otp/resend')) ?>" style="margin-top: 0.75rem;">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline btn-block">
                    <?= current_lang() === 'en' ? 'Resend OTP (60s cooldown)' : 'Kirim Ulang OTP (jeda 60 detik)' ?>
                </button>
            </form>

            <div class="auth-links">
                <a href="<?= e($backUrl ?? url('/login')) ?>"><?= current_lang() === 'en' ? 'Back to Login' : 'Kembali ke Login' ?></a>
            </div>
        </div>
    </div>
</section>
