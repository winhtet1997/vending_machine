<?php

declare(strict_types=1);

function config(?string $key = null): mixed
{
    static $config = null;

    if ($config === null) {
        $config = require dirname(__DIR__) . '/config/config.php';
    }

    if ($key === null) {
        return $config;
    }

    $value = $config;
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return null;
        }
        $value = $value[$part];
    }

    return $value;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function pull_flash(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

function base_path(): string
{
    $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));

    if ($script === '/' || $script === '.' || $script === '') {
        return '';
    }

    if (str_ends_with($script, '/public')) {
        $script = substr($script, 0, -strlen('/public'));
    }

    return rtrim($script, '/');
}

function url(string $path): string
{
    if ($path === '') {
        $path = '/';
    }
    if (!str_starts_with($path, '/')) {
        $path = '/' . $path;
    }

    return base_path() . $path;
}

function url_with(string $path, array $query): string
{
    $qs = http_build_query($query);

    return url($path) . ($qs === '' ? '' : '?' . $qs);
}

function money(string|int|float $amount): string
{
    $plain = money_input($amount);
    if (!preg_match('/^-?\d+(\.\d+)?$/', $plain)) {
        return '$0.00';
    }

    $negative = str_starts_with($plain, '-');
    $plain = ltrim($plain, '-');
    [$whole, $fraction] = array_pad(explode('.', $plain, 2), 2, '');
    if (strlen($fraction) === 1) {
        $fraction .= '0';
    }
    if ($fraction === '') {
        $fraction = '00';
    }

    return ($negative ? '-$' : '$') . $whole . '.' . $fraction;
}

function money_input(string|int|float $amount): string
{
    $value = trim((string) $amount);
    if (!preg_match('/^-?\d+(\.\d+)?$/', $value)) {
        return $value;
    }

    $negative = str_starts_with($value, '-');
    $value = ltrim($value, '-');
    [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
    $fraction = rtrim(substr(str_pad($fraction, 3, '0'), 0, 3), '0');
    $pretty = $fraction === '' ? $whole : $whole . '.' . $fraction;

    return $negative ? '-' . $pretty : $pretty;
}

function money_multiply(string $price, int $quantity): string
{
    $price = trim($price);
    if (!preg_match('/^(\d+)(?:\.(\d{1,3}))?$/', $price, $matches)) {
        throw new InvalidArgumentException('Price must be a number with up to 3 decimal places.');
    }

    $thousandths = ((int) $matches[1] * 1000) + (int) str_pad($matches[2] ?? '', 3, '0');
    $result = $thousandths * $quantity;
    $dollars = intdiv($result, 1000);
    $fraction = $result % 1000;

    return $dollars . '.' . str_pad((string) $fraction, 3, '0', STR_PAD_LEFT);
}
