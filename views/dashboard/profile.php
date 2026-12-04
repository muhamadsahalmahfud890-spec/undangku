<section class="dash-section">
    <div class="container dash-layout">
        <?php $activeMenu = 'profile'; require __DIR__ . '/_sidebar.php'; ?>

        <div class="dash-main">
            <div class="dash-header">
                <h1><?= current_lang() === 'en' ? 'Profile Settings' : 'Pengaturan Profil' ?></h1>
            </div>

            <div class="grid-2">
                <div class="panel">
                    <h2><?= current_lang() === 'en' ? 'Account Information' : 'Informasi Akun' ?></h2>
                    <form method="post" action="<?= e(url('/dashboard/profile')) ?>">
                        <?= csrf_field() ?>

                        <div class="form-group">
                            <label class="form-label" for="full_name"><?= current_lang() === 'en' ? 'Full Name' : 'Nama Lengkap' ?></label>
                            <input class="form-control" type="text" id="full_name" name="full_name" value="<?= e($user['full_name'] ?? '') ?>" required minlength="2">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="email">Email</label>
                            <input class="form-control" type="email" id="email" value="<?= e($user['email'] ?? '') ?>" disabled>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="phone"><?= current_lang() === 'en' ? 'Phone / WhatsApp' : 'Nomor HP / WhatsApp' ?></label>
                            <input class="form-control" type="text" id="phone" name="phone" value="<?= e($user['phone'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="preferred_lang"><?= current_lang() === 'en' ? 'Preferred Language' : 'Bahasa Pilihan' ?></label>
                            <select class="form-control" id="preferred_lang" name="preferred_lang">
                                <option value="id" <?= ($user['preferred_lang'] ?? 'id') === 'id' ? 'selected' : '' ?>>Bahasa Indonesia</option>
                                <option value="en" <?= ($user['preferred_lang'] ?? 'id') === 'en' ? 'selected' : '' ?>>English</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-check">
                                <input type="checkbox" name="two_factor_enabled" value="1" <?= (int) ($user['two_factor_enabled'] ?? 1) === 1 ? 'checked' : '' ?>>
                                <span><?= current_lang() === 'en' ? 'Enable Email 2FA OTP on Login' : 'Aktifkan OTP Dua Faktor via Email saat Login' ?></span>
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <?= current_lang() === 'en' ? 'Save Profile' : 'Simpan Profil' ?>
                        </button>
                    </form>
                </div>

                <div class="panel">
                    <h2><?= current_lang() === 'en' ? 'Change Password' : 'Ubah Password' ?></h2>
                    <form method="post" action="<?= e(url('/dashboard/profile/password')) ?>">
                        <?= csrf_field() ?>

                        <?php if (!empty($user['password_hash'])): ?>
                            <div class="form-group">
                                <label class="form-label" for="current_password"><?= current_lang() === 'en' ? 'Current Password' : 'Password Saat Ini' ?></label>
                                <input class="form-control" type="password" id="current_password" name="current_password" required>
                            </div>
                        <?php endif; ?>

                        <div class="form-group">
                            <label class="form-label" for="new_password"><?= current_lang() === 'en' ? 'New Password' : 'Password Baru' ?></label>
                            <input class="form-control" type="password" id="new_password" name="new_password" required minlength="8">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="new_password_confirmation"><?= current_lang() === 'en' ? 'Confirm New Password' : 'Konfirmasi Password Baru' ?></label>
                            <input class="form-control" type="password" id="new_password_confirmation" name="new_password_confirmation" required minlength="8">
                        </div>

                        <button type="submit" class="btn btn-outline">
                            <?= current_lang() === 'en' ? 'Update Password' : 'Perbarui Password' ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
