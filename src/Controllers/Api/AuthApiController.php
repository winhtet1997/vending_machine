<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Jwt;
use App\Repositories\UserRepository;
use App\Request;
use App\Route;

final class AuthApiController extends ApiController
{
    public function __construct(private UserRepository $users)
    {
    }

    #[Route('POST', '/api/login')]
    public function login(Request $request): void
    {
        $email = strtolower(trim((string) ($request->body['email'] ?? '')));
        $password = (string) ($request->body['password'] ?? '');
        $user = $email === '' ? null : $this->users->findByEmail($email);

        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            $this->json(['error' => 'Those details do not match.'], 401);
            return;
        }

        $ttl = (int) config('jwt_ttl');
        // The role comes from the database at login, then the token is signed.
        // The caller cannot change "user" into "admin" without the secret.
        $token = Jwt::encode([
            'sub' => (int) $user['id'],
            'role' => (string) $user['role'],
            'exp' => time() + $ttl,
        ], (string) config('jwt_secret'));

        $this->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => $ttl,
            'user' => [
                'id' => (int) $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
            ],
        ]);
    }
}
