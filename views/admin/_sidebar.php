<?php
$activeMenu = $activeMenu ?? 'dashboard';
?>
<aside class="dash-sidebar">
    <div class="dash-user-meta">
        <strong><?= e($admin['name'] ?? '') ?></strong>
        <span><?= e($admin['email'] ?? '') ?></span>
        <div style="margin-top: 0.4rem;">
            <span class="badge-status">Admin (Hak Akses Setara)</span>
        </div>
    </div>
    <nav class="dash-nav" aria-label="Menu Admin">
        <a href="<?= e(url('/admin/dashboard')) ?>" class="<?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
            Dashboard Admin
        </a>
        <a href="<?= e(url('/admin/orders')) ?>" class="<?= $activeMenu === 'orders' ? 'active' : '' ?>">
            Pesanan &amp; Pembayaran
        </a>
        <a href="<?= e(url('/admin/transactions')) ?>" class="<?= $activeMenu === 'transactions' ? 'active' : '' ?>">
            Riwayat Transaksi
        </a>
        <a href="<?= e(url('/admin/qris')) ?>" class="<?= $activeMenu === 'qris' ? 'active' : '' ?>">
            Kelola QRIS &amp; Bank
        </a>
        <a href="<?= e(url('/admin/vouchers')) ?>" class="<?= $activeMenu === 'vouchers' ? 'active' : '' ?>">
            Kelola Voucher
        </a>
        <a href="<?= e(url('/admin/invitations/deleted')) ?>" class="<?= $activeMenu === 'deleted_inv' ? 'active' : '' ?>">
            Retensi Undangan (30H)
        </a>
        <a href="<?= e(url('/admin/cms')) ?>" class="<?= $activeMenu === 'cms_pages' ? 'active' : '' ?>">
            Kelola Konten CMS
        </a>
        <a href="<?= e(url('/admin/banners')) ?>" class="<?= $activeMenu === 'cms_banners' ? 'active' : '' ?>">
            Banner Pengumuman
        </a>
        <a href="<?= e(url('/admin/blog')) ?>" class="<?= $activeMenu === 'cms_blog' ? 'active' : '' ?>">
            Kelola Blog &amp; SEO
        </a>
        <a href="<?= e(url('/admin/reviews')) ?>" class="<?= $activeMenu === 'cms_reviews' ? 'active' : '' ?>">
            Moderasi Review
        </a>
        <a href="<?= e(url('/admin/chat')) ?>" class="<?= $activeMenu === 'support_chat' ? 'active' : '' ?>">
            Live Chat CS
        </a>
        <a href="<?= e(url('/admin/support')) ?>" class="<?= $activeMenu === 'support_settings' ? 'active' : '' ?>">
            Jadwal CS, Libur &amp; WA
        </a>
        <a href="<?= e(url('/admin/templates')) ?>" class="<?= $activeMenu === 'templates' ? 'active' : '' ?>">
            Kelola Template
        </a>
        <a href="<?= e(url('/admin/categories-tags')) ?>" class="<?= $activeMenu === 'taxonomy' ? 'active' : '' ?>">
            Kategori &amp; Tag
        </a>
        <a href="<?= e(url('/admin/packages')) ?>" class="<?= $activeMenu === 'packages' ? 'active' : '' ?>">
            Kelola Paket
        </a>
        <a href="<?= e(url('/admin/music')) ?>" class="<?= $activeMenu === 'music' ? 'active' : '' ?>">
            Katalog Musik
        </a>
        <a href="<?= e(url('/admin/admins')) ?>" class="<?= $activeMenu === 'admins' ? 'active' : '' ?>">
            Kelola Akun Admin
        </a>
        <a href="<?= e(url('/admin/customers')) ?>" class="<?= $activeMenu === 'customers' ? 'active' : '' ?>">
            Kelola Pelanggan
        </a>
        <a href="<?= e(url('/admin/audit-logs')) ?>" class="<?= $activeMenu === 'audit' ? 'active' : '' ?>">
            Audit Log Aktivitas
        </a>
    </nav>
</aside>
