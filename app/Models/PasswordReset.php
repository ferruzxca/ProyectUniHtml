<?php

declare(strict_types=1);

namespace App\Models;

final class PasswordReset extends BaseModel
{
    public function create(int $userId, string $email): string
    {
        $token = bin2hex(random_bytes(24));

        $this->execute('UPDATE password_resets SET used_at = NOW() WHERE email = :email AND used_at IS NULL', ['email' => $email]);

        $this->insert(
            'INSERT INTO password_resets (user_id, email, token, expires_at, created_at, updated_at)
             VALUES (:user_id, :email, :token, DATE_ADD(NOW(), INTERVAL 2 HOUR), NOW(), NOW())',
            [
                'user_id' => $userId,
                'email' => $email,
                'token' => $token,
            ]
        );

        return $token;
    }

    public function findValid(string $token): ?array
    {
        return $this->fetchOne(
            'SELECT * FROM password_resets
             WHERE token = :token AND used_at IS NULL AND expires_at >= NOW()
             LIMIT 1',
            ['token' => $token]
        );
    }

    public function markUsed(int $id): void
    {
        $this->execute('UPDATE password_resets SET used_at = NOW(), updated_at = NOW() WHERE id = :id', ['id' => $id]);
    }
}

