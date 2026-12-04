<?php

declare(strict_types=1);

use Controllers\ErrorController;
use Controllers\HomeController;
use Core\Router;

/**
 * Definisi route dasar aplikasi.
 */
return static function (Router $router): void {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/health', [HomeController::class, 'health']);
    $router->get('/lang/{code}', [HomeController::class, 'switchLanguage']);

    $router->setNotFoundHandler([ErrorController::class, 'notFound']);
};
