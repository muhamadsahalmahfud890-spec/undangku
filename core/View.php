<?php

declare(strict_types=1);

namespace Core;

use RuntimeException;

/**
 * View renderer sederhana berbasis output buffering.
 */
final class View
{
    private static string $viewsPath = '';

    public static function init(string $viewsPath): void
    {
        self::$viewsPath = rtrim($viewsPath, '/\\');
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function render(string $view, array $data = [], ?string $layout = 'layouts/main'): void
    {
        $viewFile = self::resolvePath($view);
        if (!is_file($viewFile)) {
            throw new RuntimeException("View tidak ditemukan: {$view}");
        }

        $content = self::renderFile($viewFile, $data);

        if ($layout === null) {
            echo $content;
            return;
        }

        $layoutFile = self::resolvePath($layout);
        if (!is_file($layoutFile)) {
            throw new RuntimeException("Layout tidak ditemukan: {$layout}");
        }

        echo self::renderFile($layoutFile, array_merge($data, ['content' => $content]));
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function renderFile(string $filePath, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $filePath;
            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }

    private static function resolvePath(string $name): string
    {
        $normalized = str_replace(['..', '\\'], ['', '/'], ltrim($name, '/'));
        return self::$viewsPath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized) . '.php';
    }
}
