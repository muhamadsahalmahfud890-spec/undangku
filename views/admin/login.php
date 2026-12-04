<section class="auth-section">
    <div class="container">
        <div class="auth-card">
            <span class="badge">PANEL ADMINISTRATOR</span>
            <h1>Login Admin</h1>
            <p class="auth-sub">
                Masuk menggunakan akun admin yang terdaftar di database. Verifikasi OTP dua faktor wajib dilakukan sebelum mengakses dashboard.
            </p>

            <form method="post" action="<?= e(url('/admin/login')) ?>">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label" for="email">Email Admin</label>
                    <input class="form-control" type="email" id="email" name="email" value="<?= e(old('email')) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" type="password" id="password" name="password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    Lanjutkan ke OTP Admin
                </button>
            </form>

            <div class="auth-links">
                <a href="<?= e(url('/')) ?>">Kembali ke Beranda</a>
            </div>
        </div>
    </div>
</section>
