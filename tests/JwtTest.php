<?php

declare(strict_types=1);

namespace Tests;

use App\Jwt;
use PHPUnit\Framework\TestCase;

final class JwtTest extends TestCase
{
    public function testRoundTrip(): void
    {
        $token = Jwt::encode(['sub' => 3, 'role' => 'user', 'exp' => time() + 60], 'secret');
        $payload = Jwt::decode($token, 'secret');

        $this->assertIsArray($payload);
        $this->assertSame(3, $payload['sub']);
        $this->assertSame('user', $payload['role']);
    }

    public function testRejectsATamperedToken(): void
    {
        $token = Jwt::encode(['sub' => 3, 'role' => 'user', 'exp' => time() + 60], 'secret');
        $parts = explode('.', $token);
        $parts[1] = rtrim(strtr(base64_encode((string) json_encode([
            'sub' => 1,
            'role' => 'admin',
            'exp' => time() + 60,
        ])), '+/', '-_'), '=');

        $this->assertNull(Jwt::decode(implode('.', $parts), 'secret'));
    }

    public function testRejectsAnExpiredToken(): void
    {
        $token = Jwt::encode(['sub' => 3, 'role' => 'user', 'exp' => time() - 10], 'secret');

        $this->assertNull(Jwt::decode($token, 'secret'));
    }

    public function testRejectsTheWrongSecret(): void
    {
        $token = Jwt::encode(['sub' => 3, 'role' => 'user', 'exp' => time() + 60], 'secret');

        $this->assertNull(Jwt::decode($token, 'other-secret'));
    }
}
