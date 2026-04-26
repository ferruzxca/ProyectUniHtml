<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    private static ?self $instance = null;

    public function __construct(
        private readonly array $get,
        private readonly array $post,
        private readonly array $server,
        private readonly array $files,
        private array $routeParams = []
    ) {
    }

    public static function capture(): self
    {
        if (!self::$instance instanceof self) {
            self::$instance = new self($_GET, $_POST, $_SERVER, $_FILES);
        }

        return self::$instance;
    }

    public static function instance(): self
    {
        return self::$instance ?? self::capture();
    }

    public function method(): string
    {
        return strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
    }

    public function path(): string
    {
        $uri = $this->server['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        return trim($path, '/') ?: '/';
    }

    public function input(?string $key = null, mixed $default = null): mixed
    {
        $data = array_merge($this->get, $this->post);

        if ($key === null) {
            return $data;
        }

        return $data[$key] ?? $default;
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->get;
        }

        return $this->get[$key] ?? $default;
    }

    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    public function setRouteParams(array $routeParams): void
    {
        $this->routeParams = $routeParams;
    }

    public function route(string $key, mixed $default = null): mixed
    {
        return $this->routeParams[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->get, $this->post, $this->routeParams);
    }

    public function expectsJson(): bool
    {
        $accept = strtolower((string) ($this->server['HTTP_ACCEPT'] ?? ''));
        $xrw = strtolower((string) ($this->server['HTTP_X_REQUESTED_WITH'] ?? ''));

        return str_contains($accept, 'application/json') || $xrw === 'xmlhttprequest';
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function fullUrl(): string
    {
        $protocol = (!empty($this->server['HTTPS']) && $this->server['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $this->server['HTTP_HOST'] ?? 'localhost';
        $uri = $this->server['REQUEST_URI'] ?? '/';

        return $protocol . '://' . $host . $uri;
    }
}

