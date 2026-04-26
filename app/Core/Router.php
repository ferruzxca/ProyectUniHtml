<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];

    public function get(string $path, callable|array $handler, array $middlewares = []): self
    {
        return $this->add(['GET'], $path, $handler, $middlewares);
    }

    public function post(string $path, callable|array $handler, array $middlewares = []): self
    {
        return $this->add(['POST'], $path, $handler, $middlewares);
    }

    public function match(array $methods, string $path, callable|array $handler, array $middlewares = []): self
    {
        return $this->add($methods, $path, $handler, $middlewares);
    }

    public function add(array $methods, string $path, callable|array $handler, array $middlewares = []): self
    {
        $normalized = trim($path, '/') ?: '/';

        $this->routes[] = [
            'methods' => array_map('strtoupper', $methods),
            'path' => $normalized,
            'handler' => $handler,
            'middlewares' => $middlewares,
        ];

        return $this;
    }

    public function dispatch(Request $request): void
    {
        $requestPath = $request->path();

        foreach ($this->routes as $route) {
            if (!in_array($request->method(), $route['methods'], true)) {
                continue;
            }

            $pattern = $this->compilePattern($route['path']);

            if (!preg_match('#^' . $pattern . '$#', $requestPath, $matches)) {
                continue;
            }

            $params = array_filter($matches, static fn ($key): bool => is_string($key), ARRAY_FILTER_USE_KEY);
            $request->setRouteParams($params);
            Middleware::handle($request, $route['middlewares']);

            $result = $this->invoke($route['handler'], $request, $params);

            if (is_string($result)) {
                echo $result;
            }

            return;
        }

        throw new \RuntimeException('Ruta no encontrada', 404);
    }

    private function invoke(callable|array $handler, Request $request, array $params): mixed
    {
        if (is_array($handler) && is_string($handler[0])) {
            $controller = new $handler[0]();
            $method = $handler[1];

            $callable = [$controller, $method];

            return $controller->{$method}(...$this->resolveArguments($callable, $request, $params));
        }

        return $handler(...$this->resolveArguments($handler, $request, $params));
    }

    private function compilePattern(string $path): string
    {
        if ($path === '/') {
            return '/';
        }

        $segments = explode('/', trim($path, '/'));
        $compiled = array_map(static function (string $segment): string {
            if (preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $segment, $matches) === 1) {
                return '(?P<' . $matches[1] . '>[^/]+)';
            }

            return preg_quote($segment, '#');
        }, $segments);

        return implode('\/', $compiled);
    }

    private function resolveArguments(callable|array $handler, Request $request, array $params): array
    {
        $reflection = is_array($handler)
            ? new \ReflectionMethod($handler[0], $handler[1])
            : new \ReflectionFunction(\Closure::fromCallable($handler));

        $routeValues = array_values($params);
        $routeIndex = 0;
        $arguments = [];

        foreach ($reflection->getParameters() as $parameter) {
            $type = $parameter->getType();
            $typeName = $type instanceof \ReflectionNamedType ? $type->getName() : null;

            if ($typeName === Request::class) {
                $arguments[] = $request;
                continue;
            }

            if (array_key_exists($routeIndex, $routeValues)) {
                $arguments[] = $this->castRouteValue($routeValues[$routeIndex], $type);
                $routeIndex++;
                continue;
            }

            if ($parameter->isDefaultValueAvailable()) {
                $arguments[] = $parameter->getDefaultValue();
                continue;
            }

            if ($parameter->allowsNull()) {
                $arguments[] = null;
                continue;
            }

            throw new \RuntimeException('No se pudo resolver el parámetro de la ruta: ' . $parameter->getName(), 500);
        }

        return $arguments;
    }

    private function castRouteValue(mixed $value, ?\ReflectionType $type): mixed
    {
        if (!$type instanceof \ReflectionNamedType || !$type->isBuiltin()) {
            return $value;
        }

        return match ($type->getName()) {
            'int' => (int) $value,
            'float' => (float) $value,
            'bool' => filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? ($value !== '' && $value !== '0'),
            'string' => (string) $value,
            default => $value,
        };
    }
}
