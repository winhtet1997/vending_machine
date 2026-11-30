<?php

declare(strict_types=1);

namespace App;

/**
 * Marks which URL runs a controller method.
 *
 * The purchase page uses this so the address is /products/1/buy
 * instead of a file name with ?id=1.
 */
#[\Attribute(\Attribute::TARGET_METHOD)]
final class Route
{
    public function __construct(
        public readonly string $method,
        public readonly string $path,
    ) {
    }
}
