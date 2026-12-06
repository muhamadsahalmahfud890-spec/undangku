<?php
$activeMenu = $activeMenu ?? 'index';
?>
<aside class="dash-sidebar">
    <div class="dash-user-meta">
        <strong><?= e($user['full_name'] ?? '') ?></strong>
        <span><?= e($user['email'] ?? '') ?></span>
    </div>
    <nav class="dash-nav" aria-label="Menu Pelanggan">
        <a href="<?= e(url('/dashboard')) ?>" class="<?= $activeMenu === 'index' ? 'active' : '' ?>">
            <?= current_lang() === 'en' ? 'Overview' : 'Ringkasan' ?>
        </a>
        <a href="<?= e(url('/dashboard/orders')) ?>" class="<?= $activeMenu === 'orders' ? 'active' : '' ?>">
            <?= current_lang() === 'en' ? 'Order History' : 'Riwayat Pesanan' ?>
        </a>
        <a href="<?= e(url('/dashboard/transactions')) ?>" class="<?= $activeMenu === 'transactions' ? 'active' : '' ?>">
            <?= current_lang() === 'en' ? 'Transactions' : 'Riwayat Transaksi' ?>
        </a>
        <a href="<?= e(url('/dashboard/invitations')) ?>" class="<?= $activeMenu === 'invitations' ? 'active' : '' ?>">
            <?= current_lang() === 'en' ? 'Invitations' : 'Daftar Undangan' ?>
        </a>
        <a href="<?= e(url('/dashboard/favorites')) ?>" class="<?= $activeMenu === 'favorites' ? 'active' : '' ?>">
            <?= current_lang() === 'en' ? 'Favorite Templates' : 'Template Favorit' ?>
        </a>
        <a href="<?= e(url('/dashboard/reviews')) ?>" class="<?= $activeMenu === 'reviews' ? 'active' : '' ?>">
            <?= current_lang() === 'en' ? 'My Reviews' : 'Ulasan Saya' ?>
        </a>
        <a href="<?= e(url('/dashboard/profile')) ?>" class="<?= $activeMenu === 'profile' ? 'active' : '' ?>">
            <?= current_lang() === 'en' ? 'Profile Settings' : 'Pengaturan Profil' ?>
        </a>
    </nav>
</aside>
