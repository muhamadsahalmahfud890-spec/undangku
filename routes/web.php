<?php

declare(strict_types=1);

use Controllers\AdminAuthController;
use Controllers\AdminDashboardController;
use Controllers\AuthController;
use Controllers\CustomerDashboardController;
use Controllers\ErrorController;
use Controllers\GoogleAuthController;
use Controllers\HomeController;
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
    // Halaman publik & utilitas Tahap 1
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/health', [HomeController::class, 'health']);
    $router->get('/lang/{code}', [HomeController::class, 'switchLanguage']);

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
    $router->get('/dashboard/invitations', [CustomerDashboardController::class, 'invitations'], $customerGuard);
    $router->get('/dashboard/favorites', [CustomerDashboardController::class, 'favorites'], $customerGuard);
    $router->post('/dashboard/favorites/{id}/remove', [CustomerDashboardController::class, 'removeFavorite'], array_merge($customerGuard, [CsrfMiddleware::class]));
    $router->get('/dashboard/profile', [CustomerDashboardController::class, 'profile'], $customerGuard);
    $router->post('/dashboard/profile', [CustomerDashboardController::class, 'updateProfile'], array_merge($customerGuard, [CsrfMiddleware::class]));
    $router->post('/dashboard/profile/password', [CustomerDashboardController::class, 'updatePassword'], array_merge($customerGuard, [CsrfMiddleware::class]));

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

    $router->setNotFoundHandler([ErrorController::class, 'notFound']);
};
