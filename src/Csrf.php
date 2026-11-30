<?php

declare(strict_types=1);

namespace App;

/**
 * A hidden form value that must match this session.
 * It stops another website from submitting our forms while you are logged in.
 */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf'];
    }

    public static function check(?string $token): bool
    {
        $known = $_SESSION['csrf'] ?? '';

        return is_string($token) && is_string($known) && $known !== '' && hash_equals($known, $token);
    }

    public static function verify(Request $request): void
    {
        $token = $request->body['csrf'] ?? null;
        if (!self::check(is_string($token) ? $token : null)) {
            http_response_code(419);
            View::render('errors/forbidden', [
                'title' => 'Form expired',
                'message' => 'That form expired. Go back and try again.',
            ]);
            exit;
        }
    }
}
