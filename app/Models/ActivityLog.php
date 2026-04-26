<?php

declare(strict_types=1);

namespace App\Models;

final class ActivityLog extends BaseModel
{
    public function record(?int $userId, string $action, string $entityType, ?int $entityId, string $description, string $ipAddress = '0.0.0.0'): void
    {
        $this->insert(
            'INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, created_at, updated_at)
             VALUES (:user_id, :action, :entity_type, :entity_id, :description, :ip_address, NOW(), NOW())',
            [
                'user_id' => $userId,
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'description' => $description,
                'ip_address' => $ipAddress,
            ]
        );
    }

    public function recent(int $limit = 12, ?int $userId = null): array
    {
        $sql = 'SELECT al.*, CONCAT(u.first_name, " ", u.last_name) AS actor_name, r.slug AS actor_role
                FROM activity_logs al
                LEFT JOIN users u ON u.id = al.user_id
                LEFT JOIN roles r ON r.id = u.role_id';

        $params = [];

        if ($userId) {
            $sql .= ' WHERE al.user_id = :user_id';
            $params['user_id'] = $userId;
        }

        $sql .= ' ORDER BY al.created_at DESC LIMIT ' . max(1, (int) $limit);

        return $this->fetchAll($sql, $params);
    }
}

