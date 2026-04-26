<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

final class Auth
{
    private static ?self $instance = null;
    private ?array $user = null;

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function user(): ?array
    {
        if ($this->user !== null) {
            return $this->user;
        }

        $userId = Session::get('auth_user_id');

        if (!$userId) {
            return null;
        }

        $this->user = (new User())->findById((int) $userId);

        return $this->user;
    }

    public function login(array $user): void
    {
        Session::put('auth_user_id', (int) $user['id']);
        session_regenerate_id(true);
        $this->user = $user;
    }

    public function logout(): void
    {
        Session::forget('auth_user_id');
        session_regenerate_id(true);
        $this->user = null;
    }

    public function hasRole(string ...$roles): bool
    {
        $user = $this->user();

        if (!$user) {
            return false;
        }

        return in_array($user['role_slug'], $roles, true);
    }
}

