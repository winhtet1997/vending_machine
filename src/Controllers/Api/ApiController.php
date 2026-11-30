<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Jwt;
use App\Request;

abstract class ApiController
{
    protected function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    /** @return array{id: int, role: string}|null */
    protected function requireToken(Request $request): ?array
    {
        $token = $request->bearerToken();
        if ($token === null) {
            $this->json(['error' => 'Login required. Send a Bearer token.'], 401);
            return null;
        }

        $payload = Jwt::decode($token, (string) config('jwt_secret'));
        if ($payload === null || !isset($payload['sub'], $payload['role'])) {
            $this->json(['error' => 'Invalid or expired token.'], 401);
            return null;
        }

        $role = (string) $payload['role'];
        if ($role !== 'admin' && $role !== 'user') {
            $this->json(['error' => 'Invalid or expired token.'], 401);
            return null;
        }

        return [
            'id' => (int) $payload['sub'],
            'role' => $role,
        ];
    }
}
