<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Csrf;
use App\Repositories\UserRepository;
use App\Request;
use App\Route;
use App\View;

final class AuthController
{
    private const MAX_ATTEMPTS = 5;

    public function __construct(private UserRepository $users)
    {
    }

    #[Route('GET', '/login')]
    public function showLogin(Request $request): void
    {
        if (Auth::check()) {
            redirect(url('/products'));
        }

        View::render('auth/login', [
            'title' => 'Log in',
            'errors' => [],
            'email' => '',
        ]);
    }

    #[Route('POST', '/login')]
    public function login(Request $request): void
    {
        Csrf::verify($request);

        $email = strtolower(trim((string) ($request->body['email'] ?? '')));
        $password = (string) ($request->body['password'] ?? '');
        $errors = [];

        if ($email === '' || $password === '') {
            $errors['form'] = 'Email and password are required.';
        } elseif (($_SESSION['login_attempts'] ?? 0) >= self::MAX_ATTEMPTS) {
            $errors['form'] = 'Too many tries. Close this browser window and try again later.';
        } else {
            $user = $this->users->findByEmail($email);
            if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
                $_SESSION['login_attempts'] = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
                $errors['form'] = 'Those details do not match.';
            } else {
                Auth::login($user);
                flash('Logged in as ' . $user['name'] . '.');
                redirect(url('/products'));
            }
        }

        View::render('auth/login', [
            'title' => 'Log in',
            'errors' => $errors,
            'email' => $email,
        ]);
    }

    #[Route('POST', '/logout')]
    public function logout(Request $request): void
    {
        Csrf::verify($request);
        Auth::logout();
        flash('Logged out.');
        redirect(url('/login'));
    }

    #[Route('GET', '/register')]
    public function showRegister(Request $request): void
    {
        if (Auth::check()) {
            redirect(url('/products'));
        }

        View::render('auth/register', [
            'title' => 'Create account',
            'errors' => [],
            'old' => ['name' => '', 'email' => ''],
        ]);
    }

    #[Route('POST', '/register')]
    public function register(Request $request): void
    {
        Csrf::verify($request);

        $name = trim((string) ($request->body['name'] ?? ''));
        $email = strtolower(trim((string) ($request->body['email'] ?? '')));
        $password = (string) ($request->body['password'] ?? '');
        $errors = [];

        if ($name === '' || mb_strlen($name) > 100) {
            $errors['name'] = 'Name is required (100 characters max).';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
            $errors['email'] = 'Enter a valid email.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters.';
        } elseif (strlen($password) > 72) {
            $errors['password'] = 'Password must be 72 characters or fewer.';
        }
        if ($errors === [] && $this->users->findByEmail($email) !== null) {
            $errors['email'] = 'That email is already registered.';
        }

        if ($errors !== []) {
            View::render('auth/register', [
                'title' => 'Create account',
                'errors' => $errors,
                'old' => ['name' => $name, 'email' => $email],
            ]);
            return;
        }

        // A public signup is always a normal user. Admin is created from the database seed.
        $id = $this->users->create($name, $email, $password, 'user');
        Auth::login([
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'role' => 'user',
        ]);
        flash('Logged in as ' . $name . '.');
        redirect(url('/products'));
    }
}
