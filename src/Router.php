<?php

declare(strict_types=1);

namespace App;

/** Finds the controller method whose #[Route] matches this request. */
final class Router
{
    /** @param array<int, class-string> $controllers */
    public function __construct(
        private array $controllers,
        private Container $container,
    ) {
    }

    public function dispatch(Request $request): void
    {
        $match = null;
        $bestScore = -1;
        $bestParams = [];

        foreach ($this->routes() as $route) {
            if ($route['method'] !== $request->method) {
                continue;
            }

            $params = $this->match($route['path'], $request->path);
            if ($params === null) {
                continue;
            }

            $score = $this->score($route['path']);
            if ($score > $bestScore) {
                $match = $route;
                $bestScore = $score;
                $bestParams = $params;
            }
        }

        if ($match === null) {
            $this->notFound($request);
            return;
        }

        $request->params = $bestParams;
        $controller = $this->container->get($match['class']);
        $controller->{$match['action']}($request);
    }

    /** @return list<array{method: string, path: string, class: class-string, action: string}> */
    private function routes(): array
    {
        $routes = [];

        foreach ($this->controllers as $class) {
            $reflection = new \ReflectionClass($class);
            foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                foreach ($method->getAttributes(Route::class) as $attribute) {
                    /** @var Route $route */
                    $route = $attribute->newInstance();
                    $routes[] = [
                        'method' => strtoupper($route->method),
                        'path' => $route->path,
                        'class' => $class,
                        'action' => $method->getName(),
                    ];
                }
            }
        }

        return $routes;
    }

    /** @return array<string, string>|null */
    private function match(string $pattern, string $path): ?array
    {
        $patternParts = $this->parts($pattern);
        $pathParts = $this->parts($path);

        if (count($patternParts) !== count($pathParts)) {
            return null;
        }

        $params = [];
        foreach ($patternParts as $index => $part) {
            if (preg_match('/^\{([A-Za-z_][A-Za-z0-9_]*)\}$/', $part, $matches)) {
                $params[$matches[1]] = $pathParts[$index];
                continue;
            }
            if ($part !== $pathParts[$index]) {
                return null;
            }
        }

        return $params;
    }

    /** A fixed word in the URL beats a {placeholder}, so /products/create is not read as an id. */
    private function score(string $pattern): int
    {
        $score = 0;
        foreach ($this->parts($pattern) as $part) {
            $score += str_starts_with($part, '{') ? 1 : 10;
        }

        return $score;
    }

    /** @return list<string> */
    private function parts(string $path): array
    {
        $trimmed = trim($path, '/');
        if ($trimmed === '') {
            return [];
        }

        return explode('/', $trimmed);
    }

    private function notFound(Request $request): void
    {
        http_response_code(404);
        if (str_starts_with($request->path, '/api/')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Not found.']);
            return;
        }

        View::render('errors/notfound', ['title' => 'Page not found']);
    }
}
