<?php

declare(strict_types=1);

namespace Core;

/**
 * Router HTTP sederhana berbasis PHP Native.
 */
final class Router
{
    /** @var array<int, array{method: string, pattern: string, handler: callable|array{0: class-string, 1: string}}> */
    private array $routes = [];

    /** @var callable|array{0: class-string, 1: string}|null */
    private mixed $notFoundHandler = null;

    public function get(string $path, callable|array $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    public function post(string $path, callable|array $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     */
    public function setNotFoundHandler(callable|array $handler): void
    {
        $this->notFoundHandler = $handler;
    }

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     */
    private function addRoute(string $method, string $path, callable|array $handler): void
    {
        $normalized = '/' . trim($path, '/');
        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/');
        }

        // Ubah parameter {nama} menjadi named capture group
        $regex = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $normalized);
        $pattern = '#^' . $regex . '$#';

        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $requestUri): void
    {
        $method = strtoupper($method);
        if ($method === 'HEAD') {
            $method = 'GET';
        }

        $path = $this->extractPath($requestUri);

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['pattern'], $path, $matches) === 1) {
                $params = array_filter(
                    $matches,
                    static fn (int|string $key): bool => is_string($key),
                    ARRAY_FILTER_USE_KEY
                );

                $this->invoke($route['handler'], $params);
                return;
            }
        }

        $this->handleNotFound();
    }

    private function extractPath(string $requestUri): string
    {
        $rawPath = (string) (parse_url($requestUri, PHP_URL_PATH) ?? '/');
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $scriptDir = rtrim(dirname($scriptName), '/');
        $appBase = str_ends_with($scriptDir, '/public')
            ? substr($scriptDir, 0, -7)
            : $scriptDir;

        if ($scriptDir !== '' && ($rawPath === $scriptDir || str_starts_with($rawPath, $scriptDir . '/'))) {
            $rawPath = substr($rawPath, strlen($scriptDir));
        } elseif ($appBase !== '' && ($rawPath === $appBase || str_starts_with($rawPath, $appBase . '/'))) {
            $rawPath = substr($rawPath, strlen($appBase));
        }

        $normalized = '/' . trim($rawPath, '/');
        return $normalized === '' ? '/' : $normalized;
    }

    /**
     * @param callable|array{0: class-string, 1: string} $handler
     * @param array<string, string> $params
     */
    private function invoke(callable|array $handler, array $params = []): void
    {
        if (is_array($handler)) {
            [$class, $method] = $handler;
            $controller = new $class();
            $controller->$method($params);
            return;
        }

        $handler($params);
    }

    private function handleNotFound(): void
    {
        http_response_code(404);

        if ($this->notFoundHandler !== null) {
            $this->invoke($this->notFoundHandler);
            return;
        }

        echo '404 Not Found';
    }
}
