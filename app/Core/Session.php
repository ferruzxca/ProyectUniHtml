<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(array $config): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name($config['name']);
        session_set_cookie_params([
            'lifetime' => ((int) $config['lifetime']) * 60,
            'path' => '/',
            'secure' => (bool) $config['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();

        $_SESSION['_flash'] = $_SESSION['_flash_next'] ?? [];
        $_SESSION['_flash_next'] = [];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flush(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash_next'][$key] = $value;
    }

    public static function flashValue(string $key, mixed $default = null): mixed
    {
        return $_SESSION['_flash'][$key] ?? $default;
    }

    public static function keepInput(array $input): void
    {
        unset($input['_token'], $input['password'], $input['password_confirmation']);
        self::flash('_old', $input);
    }

    public static function old(string $key, mixed $default = null): mixed
    {
        return $_SESSION['_flash']['_old'][$key] ?? $default;
    }

    public static function errors(): array
    {
        return $_SESSION['_flash']['errors'] ?? [];
    }
}

