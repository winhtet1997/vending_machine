<?php

declare(strict_types=1);

namespace App;

/** Loads a page from views/ and wraps it in the shared layout. */
final class View
{
    public static function render(string $template, array $data = []): void
    {
        $data['currentUser'] = Auth::user();
        $data['flash'] = pull_flash();
        $content = self::capture($template, $data);
        extract($data, EXTR_SKIP);
        require dirname(__DIR__) . '/views/layout.php';
    }

    private static function capture(string $template, array $data): string
    {
        $file = dirname(__DIR__) . '/views/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $file;

        return (string) ob_get_clean();
    }
}
