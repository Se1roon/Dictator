<?php

declare(strict_types=1);

final class Routing
{
    private array $routes = [];

    public function get(string $path, string $controller, string $action): void
    {
        $this->add('GET', $path, $controller, $action);
    }

    public function post(string $path, string $controller, string $action): void
    {
        $this->add('POST', $path, $controller, $action);
    }

    private function add(
        string $method,
        string $path,
        string $controller,
        string $action,
    ): void {
        $this->routes[] = [
            'method' => $method,
            'pattern' => $this->createPattern($path),
            'controller' => $controller,
            'action' => $action,
        ];
    }

    private function createPattern(string $path): string
    {
        $parts = explode('/', $path);

        foreach ($parts as &$part) {
            if (str_starts_with($part, '{') && str_ends_with($part, '}')) {
                $parameterName = trim($part, '{}');
                $part = '(?P<' . $parameterName . '>\d+)';
                continue;
            }

            $part = preg_quote($part, '~');
        }
        unset($part);

        return '~^' . implode('/', $parts) . '$~';
    }

    /**
     * Runs the route for this method and path. Returns false when there is none; then
     * allowedMethods() tells a wrong method (405) apart from an unknown path (404).
     */
    public function dispatch(string $method, string $uri): bool
    {
        $path = self::path($uri);

        ## ? HEAD is a GET without the body (the web server drops it), so every GET page answers it
        if ($method === 'HEAD')
            $method = 'GET';

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (!preg_match($route['pattern'], $path, $matches)) {
                continue;
            }

            $parameters = array_filter(
                $matches,
                static fn (int|string $key): bool => is_string($key),
                ARRAY_FILTER_USE_KEY,
            );

            $parameters = array_map(
                static fn (string $value): int|string =>
                    ctype_digit($value) ? (int) $value : $value,
                $parameters,
            );

            $controllerClass = $route['controller'];
            $controller = new $controllerClass();

            if (!$controller instanceof AppController) {
                throw new \RuntimeException('Invalid controller');
            }

            $controller->{$route['action']}(...$parameters);

            return true;
        }

        return false;
    }

    /**
     * The methods this path has routes for, e.g. ['GET', 'HEAD', 'POST'] (for the Allow header).
     * Empty when the path doesn't exist at all.
     *
     * @return list<string>
     */
    public function allowedMethods(string $uri): array
    {
        $path = self::path($uri);
        $methods = [];

        foreach ($this->routes as $route) {
            if (preg_match($route['pattern'], $path))
                $methods[$route['method']] = true;
        }

        if (isset($methods['GET']))
            $methods['HEAD'] = true;

        $methods = array_keys($methods);
        sort($methods);

        return $methods;
    }

    private static function path(string $uri): string
    {
        return parse_url($uri, PHP_URL_PATH) ?: '/';
    }
}