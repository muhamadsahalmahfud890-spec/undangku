<section class="auth-section">
    <div class="container">
        <div class="auth-card">
            <span class="badge">MODE SIMULASI PENGEMBANGAN</span>
            <h1>Simulasi Google Sign-In</h1>
            <p class="auth-sub">
                Kredensial <code>GOOGLE_CLIENT_ID</code> dan <code>GOOGLE_CLIENT_SECRET</code> belum dikonfigurasi di <code>.env</code>.
                Halaman ini hanya untuk menguji alur tautan akun Google secara lokal dan dinonaktifkan pada environment produksi.
            </p>

            <form method="post" action="<?= e(url('/auth/google/simulate')) ?>">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label" for="full_name">Nama Profil Uji</label>
                    <input class="form-control" type="text" id="full_name" name="full_name" value="Pengguna Google Uji (Simulasi)" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Email Profil Uji</label>
                    <input class="form-control" type="email" id="email" name="email" value="google.simulasi@example.test" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    Lanjutkan Simulasi Google Sign-In
                </button>
            </form>

            <div class="auth-links">
                <a href="<?= e(url('/login')) ?>">Kembali ke Login</a>
            </div>
        </div>
    </div>
</section>
