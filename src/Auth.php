<?php

declare(strict_types=1);

namespace App;

/** Who is logged in, using the PHP session cookie. */
final class Auth
{
    public static function user(): ?array
    {
        $user = $_SESSION['user'] ?? null;

        return is_array($user) ? $user : null;
    }

    public static function id(): ?int
    {
        $user = self::user();

        return $user === null ? null : (int) $user['id'];
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => (string) $user['name'],
            'email' => (string) $user['email'],
            'role' => (string) $user['role'],
        ];
        unset($_SESSION['login_attempts']);
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
        session_start();
        session_regenerate_id(true);
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            flash('Please log in first.', 'error');
            redirect(url('/login'));
        }
    }

    /** The role check lives on the server. Hiding a button is not enough. */
    public static function requireRole(string $role): void
    {
        self::requireLogin();
        if ((self::user()['role'] ?? '') !== $role) {
            http_response_code(403);
            View::render('errors/forbidden', [
                'title' => 'Not allowed',
                'message' => 'This page is for admins.',
            ]);
            exit;
        }
    }
}
