<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\FileStorage;

final class User extends BaseModel
{
    public function findByEmail(string $email): ?array
    {
        return $this->fetchOne(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.email = :email
             LIMIT 1',
            ['email' => mb_strtolower(trim($email))]
        );
    }

    public function findById(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name,
                    sp.institution, sp.career, sp.semester, sp.interests,
                    tp.professional_title, tp.expertise, tp.experience_years, tp.website,
                    ap.department, ap.access_level
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             LEFT JOIN student_profiles sp ON sp.user_id = u.id
             LEFT JOIN teacher_profiles tp ON tp.user_id = u.id
             LEFT JOIN admin_profiles ap ON ap.user_id = u.id
             WHERE u.id = :id
             LIMIT 1',
            ['id' => $id]
        );
    }

    public function findByResetToken(string $token): ?array
    {
        return $this->fetchOne(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name
             FROM password_resets pr
             INNER JOIN users u ON u.id = pr.user_id
             INNER JOIN roles r ON r.id = u.role_id
             WHERE pr.token = :token
               AND pr.used_at IS NULL
               AND pr.expires_at >= NOW()
             LIMIT 1',
            ['token' => $token]
        );
    }

    public function createUser(array $data, string $roleSlug = 'student'): int
    {
        return $this->transaction(function () use ($data, $roleSlug): int {
            $roleId = (int) $this->fetchValue('SELECT id FROM roles WHERE slug = :slug LIMIT 1', ['slug' => $roleSlug]);

            $userId = $this->insert(
                'INSERT INTO users (role_id, first_name, last_name, email, password_hash, phone, bio, status, created_at, updated_at)
                 VALUES (:role_id, :first_name, :last_name, :email, :password_hash, :phone, :bio, "active", NOW(), NOW())',
                [
                    'role_id' => $roleId,
                    'first_name' => trim($data['first_name']),
                    'last_name' => trim($data['last_name']),
                    'email' => mb_strtolower(trim($data['email'])),
                    'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                    'phone' => trim((string) ($data['phone'] ?? '')),
                    'bio' => trim((string) ($data['bio'] ?? '')),
                ]
            );

            $this->ensureProfileRecord($userId, $roleSlug);

            return $userId;
        });
    }

    public function updateLastLogin(int $userId): void
    {
        $this->execute('UPDATE users SET last_login_at = NOW() WHERE id = :id', ['id' => $userId]);
    }

    public function updatePassword(int $userId, string $password): void
    {
        $this->execute(
            'UPDATE users SET password_hash = :password_hash, updated_at = NOW() WHERE id = :id',
            [
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'id' => $userId,
            ]
        );
    }

    public function updateProfile(int $userId, array $data, ?array $avatarFile = null): void
    {
        $user = $this->findById($userId);

        if (!$user) {
            throw new \RuntimeException('Usuario no encontrado.', 404);
        }

        $avatarPath = $user['avatar_path'];

        if ($avatarFile && ($avatarFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $avatarPath = FileStorage::store(
                $avatarFile,
                'storage/uploads/avatars',
                ['image/jpeg', 'image/png', 'image/webp'],
                5
            );
            FileStorage::delete($user['avatar_path']);
        }

        $this->transaction(function () use ($user, $userId, $data, $avatarPath): void {
            $this->execute(
                'UPDATE users
                 SET first_name = :first_name,
                     last_name = :last_name,
                     email = :email,
                     phone = :phone,
                     bio = :bio,
                     avatar_path = :avatar_path,
                     updated_at = NOW()
                 WHERE id = :id',
                [
                    'first_name' => trim($data['first_name']),
                    'last_name' => trim($data['last_name']),
                    'email' => mb_strtolower(trim($data['email'])),
                    'phone' => trim((string) ($data['phone'] ?? '')),
                    'bio' => trim((string) ($data['bio'] ?? '')),
                    'avatar_path' => $avatarPath,
                    'id' => $userId,
                ]
            );

            match ($user['role_slug']) {
                'student' => $this->updateStudentProfile($userId, $data),
                'teacher' => $this->updateTeacherProfile($userId, $data),
                'admin' => $this->updateAdminProfile($userId, $data),
                default => null,
            };
        });
    }

    public function allForAdmin(array $filters = []): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['role'])) {
            $where[] = 'r.slug = :role';
            $params['role'] = $filters['role'];
        }

        if (!empty($filters['status'])) {
            $where[] = 'u.status = :status';
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['search'])) {
            $where[] = '(u.first_name LIKE :search OR u.last_name LIKE :search OR u.email LIKE :search)';
            $params['search'] = '%' . trim($filters['search']) . '%';
        }

        $sql = 'SELECT u.id, u.first_name, u.last_name, u.email, u.status, u.last_login_at, u.created_at,
                       r.slug AS role_slug, r.name AS role_name,
                       COUNT(DISTINCT c.id) AS total_courses,
                       COUNT(DISTINCT e.id) AS total_enrollments
                FROM users u
                INNER JOIN roles r ON r.id = u.role_id
                LEFT JOIN courses c ON c.teacher_id = u.id
                LEFT JOIN enrollments e ON e.student_id = u.id
                ' . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . '
                GROUP BY u.id, r.slug, r.name
                ORDER BY u.created_at DESC';

        return $this->fetchAll($sql, $params);
    }

    public function roles(): array
    {
        return $this->fetchAll('SELECT id, slug, name FROM roles ORDER BY id');
    }

    public function teacherOptions(): array
    {
        return $this->fetchAll(
            'SELECT u.id, CONCAT(u.first_name, " ", u.last_name) AS full_name, u.email
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id AND r.slug = "teacher"
             WHERE u.status = "active"
             ORDER BY u.first_name ASC, u.last_name ASC'
        );
    }

    public function toggleStatus(int $targetUserId): void
    {
        $this->execute(
            'UPDATE users
             SET status = CASE WHEN status = "active" THEN "inactive" ELSE "active" END,
                 updated_at = NOW()
             WHERE id = :id',
            ['id' => $targetUserId]
        );
    }

    public function changeRole(int $targetUserId, string $roleSlug): void
    {
        $this->transaction(function () use ($targetUserId, $roleSlug): void {
            $roleId = (int) $this->fetchValue('SELECT id FROM roles WHERE slug = :slug LIMIT 1', ['slug' => $roleSlug]);

            $this->execute(
                'UPDATE users SET role_id = :role_id, updated_at = NOW() WHERE id = :id',
                ['role_id' => $roleId, 'id' => $targetUserId]
            );

            $this->ensureProfileRecord($targetUserId, $roleSlug);
        });
    }

    private function ensureProfileRecord(int $userId, string $roleSlug): void
    {
        match ($roleSlug) {
            'student' => $this->execute(
                'INSERT INTO student_profiles (user_id, created_at, updated_at)
                 VALUES (:user_id, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE updated_at = VALUES(updated_at)',
                ['user_id' => $userId]
            ),
            'teacher' => $this->execute(
                'INSERT INTO teacher_profiles (user_id, created_at, updated_at)
                 VALUES (:user_id, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE updated_at = VALUES(updated_at)',
                ['user_id' => $userId]
            ),
            'admin' => $this->execute(
                'INSERT INTO admin_profiles (user_id, created_at, updated_at)
                 VALUES (:user_id, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE updated_at = VALUES(updated_at)',
                ['user_id' => $userId]
            ),
            default => null,
        };
    }

    private function updateStudentProfile(int $userId, array $data): void
    {
        $this->execute(
            'UPDATE student_profiles
             SET institution = :institution,
                 career = :career,
                 semester = :semester,
                 interests = :interests,
                 updated_at = NOW()
             WHERE user_id = :user_id',
            [
                'institution' => trim((string) ($data['institution'] ?? '')),
                'career' => trim((string) ($data['career'] ?? '')),
                'semester' => trim((string) ($data['semester'] ?? '')),
                'interests' => trim((string) ($data['interests'] ?? '')),
                'user_id' => $userId,
            ]
        );
    }

    private function updateTeacherProfile(int $userId, array $data): void
    {
        $this->execute(
            'UPDATE teacher_profiles
             SET professional_title = :professional_title,
                 expertise = :expertise,
                 experience_years = :experience_years,
                 website = :website,
                 updated_at = NOW()
             WHERE user_id = :user_id',
            [
                'professional_title' => trim((string) ($data['professional_title'] ?? '')),
                'expertise' => trim((string) ($data['expertise'] ?? '')),
                'experience_years' => (int) ($data['experience_years'] ?? 0),
                'website' => trim((string) ($data['website'] ?? '')),
                'user_id' => $userId,
            ]
        );
    }

    private function updateAdminProfile(int $userId, array $data): void
    {
        $this->execute(
            'UPDATE admin_profiles
             SET department = :department,
                 access_level = :access_level,
                 updated_at = NOW()
             WHERE user_id = :user_id',
            [
                'department' => trim((string) ($data['department'] ?? '')),
                'access_level' => trim((string) ($data['access_level'] ?? 'Super administrador')),
                'user_id' => $userId,
            ]
        );
    }
}
