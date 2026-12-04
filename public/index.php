<?php

declare(strict_types=1);

use Core\App;
use Core\Router;

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'App.php';

App::boot(dirname(__DIR__));

$router = new Router();
$registerRoutes = require App::rootPath() . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . 'web.php';
$registerRoutes($router);

$requestMethod = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');

$router->dispatch($requestMethod, $requestUri);
