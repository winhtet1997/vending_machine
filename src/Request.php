<?php

declare(strict_types=1);

namespace App;

/** What the browser sent on this request. */
final class Request
{
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query,
        public readonly array $body,
        public array $params = [],
    ) {
    }

    public static function fromGlobals(): self
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base = base_path();

        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base)) ?: '/';
        }

        if (str_starts_with($uri, '/public/')) {
            $uri = substr($uri, strlen('/public')) ?: '/';
        } elseif ($uri === '/public') {
            $uri = '/';
        }

        $path = '/' . trim($uri, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        $body = $_POST;
        $contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
        if ($body === [] && (str_contains($contentType, 'application/json') || in_array($method, ['PUT', 'PATCH', 'DELETE'], true))) {
            $raw = file_get_contents('php://input') ?: '';
            if ($raw !== '') {
                $decoded = json_decode($raw, true);
                $body = is_array($decoded) ? $decoded : [];
            }
        }

        return new self($method, $path, $_GET, $body);
    }

    public function bearerToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';

        if ($header === '' && function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            $header = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        }

        if (preg_match('/^Bearer\s+(\S+)$/i', trim((string) $header), $matches)) {
            return $matches[1];
        }

        return null;
    }
}
