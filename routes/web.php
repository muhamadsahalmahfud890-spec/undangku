<?php

declare(strict_types=1);

use Controllers\AdminAuthController;
use Controllers\AdminCmsController;
use Controllers\AdminDashboardController;
use Controllers\AdminInvitationController;
use Controllers\AdminPackageMusicController;
use Controllers\AdminPaymentController;
use Controllers\AdminSupportController;
use Controllers\AdminTaxonomyController;
use Controllers\AdminTemplateController;
use Controllers\AuthController;
use Controllers\CatalogController;
use Controllers\CheckoutController;
use Controllers\CmsPublicController;
use Controllers\CustomerDashboardController;
use Controllers\ErrorController;
use Controllers\GoogleAuthController;
use Controllers\HomeController;
use Controllers\InvitationEditorController;
use Controllers\LiveChatController;
use Controllers\PublicInvitationController;
use Controllers\RenewalController;
use Core\Router;
use Middleware\AdminAuthMiddleware;
use Middleware\AdminGuestMiddleware;
use Middleware\AuthMiddleware;
use Middleware\AuthorizeAdminMiddleware;
use Middleware\AuthorizeCustomerMiddleware;
use Middleware\CsrfMiddleware;
use Middleware\GuestMiddleware;

/**
 * Definisi route aplikasi.
 */
return static function (Router $router): void {
    // Halaman publik & utilitas
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/health', [HomeController::class, 'health']);
    $router->get('/lang/{code}', [HomeController::class, 'switchLanguage']);

    // Katalog Template, Detail, Demo Interaktif, Paket, & Favorit
    $router->get('/templates', [CatalogController::class, 'index']);
    $router->get('/templates/{slug}', [CatalogController::class, 'show']);
    $router->get('/templates/{slug}/demo', [CatalogController::class, 'demo']);
    $router->get('/packages', [CatalogController::class, 'packages']);
    $router->post('/favorites/{id}/toggle', [CatalogController::class, 'toggleFavorite'], [AuthMiddleware::class, AuthorizeCustomerMiddleware::class, CsrfMiddleware::class]);

    // Halaman CMS Publik, Blog, FAQ, Contact Us, & Review
    $router->get('/about', [CmsPublicController::class, 'about']);
    $router->get('/faq', [CmsPublicController::class, 'faq']);
    $router->get('/terms', [CmsPublicController::class, 'terms']);
    $router->get('/privacy', [CmsPublicController::class, 'privacy']);
    $router->get('/how-to-order', [CmsPublicController::class, 'howToOrder']);
    $router->get('/contact', [CmsPublicController::class, 'contact']);
    $router->post('/contact', [CmsPublicController::class, 'sendContact'], [CsrfMiddleware::class]);
    $router->get('/blog', [CmsPublicController::class, 'blog']);
    $router->get('/blog/{slug}', [CmsPublicController::class, 'blogDetail']);
    $router->get('/reviews', [CmsPublicController::class, 'reviews']);

    // Autentikasi Pelanggan
    $router->get('/register', [AuthController::class, 'showRegister'], [GuestMiddleware::class]);
    $router->post('/register', [AuthController::class, 'register'], [GuestMiddleware::class, CsrfMiddleware::class]);
    $router->get('/verify-email', [AuthController::class, 'showVerifyEmail']);
    $router->post('/verify-email/resend', [AuthController::class, 'resendVerification'], [CsrfMiddleware::class]);

    $router->get('/login', [AuthController::class, 'showLogin'], [GuestMiddleware::class]);
    $router->post('/login', [AuthController::class, 'login'], [GuestMiddleware::class, CsrfMiddleware::class]);
    $router->get('/login/otp', [AuthController::class, 'showOtpForm'], [GuestMiddleware::class]);
    $router->post('/login/otp', [AuthController::class, 'verifyOtp'], [GuestMiddleware::class, CsrfMiddleware::class]);
    $router->post('/login/otp/resend', [AuthController::class, 'resendOtp'], [GuestMiddleware::class, CsrfMiddleware::class]);

    $router->get('/forgot-password', [AuthController::class, 'showForgotPassword'], [GuestMiddleware::class]);
    $router->post('/forgot-password', [AuthController::class, 'sendResetLink'], [GuestMiddleware::class, CsrfMiddleware::class]);
    $router->get('/reset-password', [AuthController::class, 'showResetPassword'], [GuestMiddleware::class]);
    $router->post('/reset-password', [AuthController::class, 'resetPassword'], [GuestMiddleware::class, CsrfMiddleware::class]);

    $router->get('/auth/google', [GoogleAuthController::class, 'redirect'], [GuestMiddleware::class]);
    $router->get('/auth/google/callback', [GoogleAuthController::class, 'callback'], [GuestMiddleware::class]);
    $router->get('/auth/google/simulate', [GoogleAuthController::class, 'showSimulation'], [GuestMiddleware::class]);
    $router->post('/auth/google/simulate', [GoogleAuthController::class, 'handleSimulation'], [GuestMiddleware::class, CsrfMiddleware::class]);

    $router->post('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class, CsrfMiddleware::class]);

    // Dashboard Pelanggan (Terproteksi Auth + Otorisasi Pelanggan)
    $customerGuard = [AuthMiddleware::class, AuthorizeCustomerMiddleware::class];
    $router->get('/dashboard', [CustomerDashboardController::class, 'index'], $customerGuard);
    $router->get('/dashboard/orders', [CustomerDashboardController::class, 'orders'], $customerGuard);
    $router->get('/dashboard/transactions', [CustomerDashboardController::class, 'transactions'], $customerGuard);
    $router->get('/dashboard/invitations', [CustomerDashboardController::class, 'invitations'], $customerGuard);
    $router->get('/dashboard/favorites', [CustomerDashboardController::class, 'favorites'], $customerGuard);
    $router->post('/dashboard/favorites/{id}/remove', [CustomerDashboardController::class, 'removeFavorite'], array_merge($customerGuard, [CsrfMiddleware::class]));
    $router->get('/dashboard/profile', [CustomerDashboardController::class, 'profile'], $customerGuard);
    $router->post('/dashboard/profile', [CustomerDashboardController::class, 'updateProfile'], array_merge($customerGuard, [CsrfMiddleware::class]));
    $router->post('/dashboard/profile/password', [CustomerDashboardController::class, 'updatePassword'], array_merge($customerGuard, [CsrfMiddleware::class]));
    $router->get('/dashboard/reviews', [CustomerDashboardController::class, 'reviews'], $customerGuard);
    $router->post('/dashboard/reviews', [CustomerDashboardController::class, 'storeReview'], array_merge($customerGuard, [CsrfMiddleware::class]));

    // Editor Undangan & Live Preview (Pelanggan Terverifikasi)
    $router->post('/editor/create', [InvitationEditorController::class, 'createFromTemplate'], array_merge($customerGuard, [CsrfMiddleware::class]));
    $router->get('/editor/{id}', [InvitationEditorController::class, 'edit'], $customerGuard);
    $router->post('/editor/{id}/save', [InvitationEditorController::class, 'saveDraft'], array_merge($customerGuard, [CsrfMiddleware::class]));
    $router->post('/editor/{id}/autosave', [InvitationEditorController::class, 'autosave'], array_merge($customerGuard, [CsrfMiddleware::class]));
    $router->post('/editor/{id}/package', [InvitationEditorController::class, 'changePackage'], array_merge($customerGuard, [CsrfMiddleware::class]));
    $router->post('/editor/{id}/photos', [InvitationEditorController::class, 'uploadPhoto'], array_merge($customerGuard, [CsrfMiddleware::class]));
    $router->post('/editor/{id}/photos/reorder', [InvitationEditorController::class, 'reorderPhotos'], array_merge($customerGuard, [CsrfMiddleware::class]));
    $router->post('/editor/{id}/photos/{photoId}/replace', [InvitationEditorController::class, 'replacePhoto'], array_merge($customerGuard, [CsrfMiddleware::class]));
    $router->post('/editor/{id}/photos/{photoId}/delete', [InvitationEditorController::class, 'deletePhoto'], array_merge($customerGuard, [CsrfMiddleware::class]));

    // Checkout & Pembayaran Manual (Pelanggan)
    $router->get('/checkout/{id}', [CheckoutController::class, 'show'], $customerGuard);
    $router->post('/checkout/{id}', [CheckoutController::class, 'store'], array_merge($customerGuard, [CsrfMiddleware::class]));
    $router->get('/orders/{orderNumber}/pay', [CheckoutController::class, 'pay'], $customerGuard);
    $router->post('/orders/{orderNumber}/proof', [CheckoutController::class, 'uploadProof'], array_merge($customerGuard, [CsrfMiddleware::class]));
    $router->get('/payment-proofs/{id}', [CheckoutController::class, 'viewOwnProof'], $customerGuard);

    // Perpanjangan Masa Aktif, Soft Delete, Amplop Digital, & Pengaturan RSVP (Pelanggan)
    $router->get('/invitations/{id}/renew', [RenewalController::class, 'showRenew'], $customerGuard);
    $router->post('/invitations/{id}/renew', [RenewalController::class, 'storeRenew'], array_merge($customerGuard, [CsrfMiddleware::class]));
    $router->post('/invitations/{id}/delete', [RenewalController::class, 'softDelete'], array_merge($customerGuard, [CsrfMiddleware::class]));
    $router->post('/editor/{id}/rsvp-settings', [RenewalController::class, 'updateRsvpSettings'], array_merge($customerGuard, [CsrfMiddleware::class]));
    $router->post('/editor/{id}/envelopes', [RenewalController::class, 'storeEnvelope'], array_merge($customerGuard, [CsrfMiddleware::class]));
    $router->post('/editor/{id}/envelopes/{envId}/delete', [RenewalController::class, 'deleteEnvelope'], array_merge($customerGuard, [CsrfMiddleware::class]));

    // Autentikasi Admin
    $router->get('/admin/login', [AdminAuthController::class, 'showLogin'], [AdminGuestMiddleware::class]);
    $router->post('/admin/login', [AdminAuthController::class, 'login'], [AdminGuestMiddleware::class, CsrfMiddleware::class]);
    $router->get('/admin/otp', [AdminAuthController::class, 'showOtpForm'], [AdminGuestMiddleware::class]);
    $router->post('/admin/otp', [AdminAuthController::class, 'verifyOtp'], [AdminGuestMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/otp/resend', [AdminAuthController::class, 'resendOtp'], [AdminGuestMiddleware::class, CsrfMiddleware::class]);
    $router->post('/admin/logout', [AdminAuthController::class, 'logout'], [AdminAuthMiddleware::class, CsrfMiddleware::class]);

    // Dashboard Admin (Terproteksi Auth + Otorisasi Admin Setara)
    $adminGuard = [AdminAuthMiddleware::class, AuthorizeAdminMiddleware::class];
    $router->get('/admin/dashboard', [AdminDashboardController::class, 'index'], $adminGuard);
    $router->get('/admin/admins', [AdminDashboardController::class, 'admins'], $adminGuard);
    $router->post('/admin/admins', [AdminDashboardController::class, 'createAdmin'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/admins/{id}/toggle-status', [AdminDashboardController::class, 'toggleAdminStatus'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->get('/admin/customers', [AdminDashboardController::class, 'customers'], $adminGuard);
    $router->post('/admin/customers/{id}/toggle-status', [AdminDashboardController::class, 'toggleCustomerStatus'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->get('/admin/audit-logs', [AdminDashboardController::class, 'auditLogs'], $adminGuard);

    // Admin CRUD Template & Preview
    $router->get('/admin/templates', [AdminTemplateController::class, 'index'], $adminGuard);
    $router->get('/admin/templates/create', [AdminTemplateController::class, 'create'], $adminGuard);
    $router->post('/admin/templates', [AdminTemplateController::class, 'store'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->get('/admin/templates/{id}/edit', [AdminTemplateController::class, 'edit'], $adminGuard);
    $router->post('/admin/templates/{id}/update', [AdminTemplateController::class, 'update'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/templates/{id}/status', [AdminTemplateController::class, 'updateStatus'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/templates/{id}/delete', [AdminTemplateController::class, 'destroy'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/templates/{id}/previews', [AdminTemplateController::class, 'addPreview'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/templates/{id}/previews/{previewId}/delete', [AdminTemplateController::class, 'deletePreview'], array_merge($adminGuard, [CsrfMiddleware::class]));

    // Admin CRUD Kategori & Tag
    $router->get('/admin/categories-tags', [AdminTaxonomyController::class, 'index'], $adminGuard);
    $router->post('/admin/categories', [AdminTaxonomyController::class, 'storeCategory'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/categories/{id}/update', [AdminTaxonomyController::class, 'updateCategory'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/categories/{id}/delete', [AdminTaxonomyController::class, 'deleteCategory'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/tags', [AdminTaxonomyController::class, 'storeTag'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/tags/{id}/delete', [AdminTaxonomyController::class, 'deleteTag'], array_merge($adminGuard, [CsrfMiddleware::class]));

    // Admin CRUD Paket, Fasilitas, & Katalog Musik
    $router->get('/admin/packages', [AdminPackageMusicController::class, 'packages'], $adminGuard);
    $router->post('/admin/packages', [AdminPackageMusicController::class, 'storePackage'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->get('/admin/packages/{id}/edit', [AdminPackageMusicController::class, 'editPackage'], $adminGuard);
    $router->post('/admin/packages/{id}/update', [AdminPackageMusicController::class, 'updatePackage'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/packages/{id}/delete', [AdminPackageMusicController::class, 'deletePackage'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/packages/{id}/features', [AdminPackageMusicController::class, 'storeFeature'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/packages/{id}/features/{featureId}/delete', [AdminPackageMusicController::class, 'deleteFeature'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->get('/admin/music', [AdminPackageMusicController::class, 'music'], $adminGuard);
    $router->post('/admin/music', [AdminPackageMusicController::class, 'storeMusic'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/music/{id}/toggle', [AdminPackageMusicController::class, 'toggleMusic'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/music/{id}/delete', [AdminPackageMusicController::class, 'deleteMusic'], array_merge($adminGuard, [CsrfMiddleware::class]));

    // Admin Pesanan, Verifikasi Pembayaran, Transaksi, QRIS, & Voucher
    $router->get('/admin/orders', [AdminPaymentController::class, 'orders'], $adminGuard);
    $router->get('/admin/orders/{id}', [AdminPaymentController::class, 'showOrder'], $adminGuard);
    $router->get('/admin/payment-proofs/{id}', [AdminPaymentController::class, 'viewProof'], $adminGuard);
    $router->post('/admin/payments/{txId}/approve', [AdminPaymentController::class, 'approvePayment'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/payments/{txId}/reject', [AdminPaymentController::class, 'rejectPayment'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->get('/admin/transactions', [AdminPaymentController::class, 'transactions'], $adminGuard);
    $router->get('/admin/qris', [AdminPaymentController::class, 'channels'], $adminGuard);
    $router->post('/admin/qris', [AdminPaymentController::class, 'storeChannel'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/qris/{id}/toggle', [AdminPaymentController::class, 'toggleChannel'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/qris/{id}/delete', [AdminPaymentController::class, 'deleteChannel'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->get('/admin/vouchers', [AdminPaymentController::class, 'vouchers'], $adminGuard);
    $router->post('/admin/vouchers', [AdminPaymentController::class, 'storeVoucher'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/vouchers/{id}/toggle', [AdminPaymentController::class, 'toggleVoucher'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/vouchers/{id}/delete', [AdminPaymentController::class, 'deleteVoucher'], array_merge($adminGuard, [CsrfMiddleware::class]));

    // Admin Retensi & Pemulihan Undangan (Soft Delete 30 Hari)
    $router->get('/admin/invitations/deleted', [AdminInvitationController::class, 'deletedList'], $adminGuard);
    $router->post('/admin/invitations/{id}/restore', [AdminInvitationController::class, 'restore'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/invitations/purge-expired', [AdminInvitationController::class, 'purgeExpired'], array_merge($adminGuard, [CsrfMiddleware::class]));

    // Admin CMS, Banner Pengumuman, Blog & SEO, serta Moderasi Review
    $router->get('/admin/cms', [AdminCmsController::class, 'pages'], $adminGuard);
    $router->post('/admin/cms/pages', [AdminCmsController::class, 'savePageContent'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/cms/contacts', [AdminCmsController::class, 'storeContact'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/cms/contacts/{id}/delete', [AdminCmsController::class, 'deleteContact'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/cms/steps', [AdminCmsController::class, 'storeStep'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/cms/steps/{id}/delete', [AdminCmsController::class, 'deleteStep'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->get('/admin/banners', [AdminCmsController::class, 'banners'], $adminGuard);
    $router->post('/admin/banners', [AdminCmsController::class, 'storeBanner'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/banners/{id}/toggle', [AdminCmsController::class, 'toggleBanner'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/banners/{id}/delete', [AdminCmsController::class, 'deleteBanner'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->get('/admin/blog', [AdminCmsController::class, 'blog'], $adminGuard);
    $router->post('/admin/blog/categories', [AdminCmsController::class, 'storeBlogCategory'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/blog/categories/{id}/delete', [AdminCmsController::class, 'deleteBlogCategory'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/blog/articles', [AdminCmsController::class, 'storeBlogArticle'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/blog/articles/{id}/toggle', [AdminCmsController::class, 'toggleBlogStatus'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/blog/articles/{id}/delete', [AdminCmsController::class, 'deleteBlogArticle'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->get('/admin/reviews', [AdminCmsController::class, 'reviews'], $adminGuard);
    $router->post('/admin/reviews/{id}/toggle', [AdminCmsController::class, 'toggleReviewPublish'], array_merge($adminGuard, [CsrfMiddleware::class]));

    // Live Chat CS Publik/Pelanggan (SSE Real-Time + Riwayat 30 Hari)
    $router->get('/chat/status', [LiveChatController::class, 'status']);
    $router->get('/chat/conversations', [LiveChatController::class, 'conversations']);
    $router->get('/chat/messages', [LiveChatController::class, 'messages']);
    $router->get('/chat/stream', [LiveChatController::class, 'stream']);
    $router->post('/chat/send', [LiveChatController::class, 'send'], [CsrfMiddleware::class]);
    $router->post('/chat/close', [LiveChatController::class, 'close'], [CsrfMiddleware::class]);
    $router->post('/chat/reopen', [LiveChatController::class, 'reopen'], [CsrfMiddleware::class]);

    // Admin Live Chat CS, Jadwal Operasional, Hari Libur, WhatsApp & Log Email (tanpa penugasan & tanpa hapus)
    $router->get('/admin/chat', [AdminSupportController::class, 'chatIndex'], $adminGuard);
    $router->get('/admin/chat/conversations', [AdminSupportController::class, 'chatConversationsJson'], $adminGuard);
    $router->get('/admin/chat/stream', [AdminSupportController::class, 'chatStream'], $adminGuard);
    $router->get('/admin/chat/{id}/messages', [AdminSupportController::class, 'chatMessagesJson'], $adminGuard);
    $router->post('/admin/chat/{id}/reply', [AdminSupportController::class, 'chatReply'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/chat/{id}/close', [AdminSupportController::class, 'chatClose'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->get('/admin/support', [AdminSupportController::class, 'supportIndex'], $adminGuard);
    $router->post('/admin/support/schedules', [AdminSupportController::class, 'saveSchedules'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/support/holidays', [AdminSupportController::class, 'storeHoliday'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/support/holidays/{id}/delete', [AdminSupportController::class, 'deleteHoliday'], array_merge($adminGuard, [CsrfMiddleware::class]));
    $router->post('/admin/support/whatsapp', [AdminSupportController::class, 'saveWhatsapp'], array_merge($adminGuard, [CsrfMiddleware::class]));

    // Undangan Publik Berdasarkan Slug Unik (Ditempatkan terakhir sebelum 404)
    $router->get('/{slug}', [PublicInvitationController::class, 'show']);
    $router->post('/{slug}/rsvp', [PublicInvitationController::class, 'submitRsvp'], [CsrfMiddleware::class]);
    $router->post('/{slug}/guestbook', [PublicInvitationController::class, 'submitGuestbook'], [CsrfMiddleware::class]);

    $router->setNotFoundHandler([ErrorController::class, 'notFound']);
};
