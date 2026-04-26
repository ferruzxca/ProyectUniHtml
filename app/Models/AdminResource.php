<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\FileStorage;

final class AdminResource extends BaseModel
{
    public function all(array $filters = []): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['type'])) {
            $where[] = 'resource_type = :resource_type';
            $params['resource_type'] = $filters['type'];
        }

        if (($filters['status'] ?? '') !== '') {
            $where[] = 'is_active = :is_active';
            $params['is_active'] = $filters['status'] === 'active' ? 1 : 0;
        }

        if (!empty($filters['search'])) {
            $where[] = '(title LIKE :search OR description LIKE :search)';
            $params['search'] = '%' . trim((string) $filters['search']) . '%';
        }

        return $this->fetchAll(
            'SELECT *
             FROM admin_resources
             ' . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . '
             ORDER BY is_active DESC, updated_at DESC, id DESC',
            $params
        );
    }

    public function active(int $limit = 12): array
    {
        return $this->fetchAll(
            'SELECT *
             FROM admin_resources
             WHERE is_active = 1
             ORDER BY updated_at DESC, id DESC
             LIMIT ' . max(1, $limit)
        );
    }

    public function activeForCourseCreation(int $limit = 6): array
    {
        return $this->fetchAll(
            'SELECT *
             FROM admin_resources
             WHERE is_active = 1
               AND resource_type IN ("guide", "exam_template", "certificate_template", "new_course_pack")
             ORDER BY FIELD(resource_type, "new_course_pack", "guide", "exam_template", "certificate_template"), updated_at DESC
             LIMIT ' . max(1, $limit)
        );
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT * FROM admin_resources WHERE id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    public function countsByType(): array
    {
        return $this->fetchAll(
            'SELECT resource_type, COUNT(*) AS total
             FROM admin_resources
             GROUP BY resource_type
             ORDER BY resource_type ASC'
        );
    }

    public function create(array $data, ?array $file = null): int
    {
        [$sourceType, $filePath, $fileSize, $externalUrl] = $this->resolvePayloadFiles($data, $file);

        if ($sourceType === 'upload' && !$filePath) {
            throw new \RuntimeException('Debes subir un archivo válido para este recurso.');
        }

        return $this->insert(
            'INSERT INTO admin_resources (
                title, resource_type, description, source_type, file_path, external_url, file_size, is_active, created_at, updated_at
             ) VALUES (
                :title, :resource_type, :description, :source_type, :file_path, :external_url, :file_size, :is_active, NOW(), NOW()
             )',
            [
                'title' => trim((string) $data['title']),
                'resource_type' => trim((string) $data['resource_type']),
                'description' => trim((string) ($data['description'] ?? '')),
                'source_type' => $sourceType,
                'file_path' => $filePath,
                'external_url' => $externalUrl,
                'file_size' => $fileSize,
                'is_active' => !empty($data['is_active']) ? 1 : 0,
            ]
        );
    }

    public function updateResource(int $id, array $data, ?array $file = null): void
    {
        $resource = $this->find($id);

        if (!$resource) {
            throw new \RuntimeException('Recurso institucional no encontrado.', 404);
        }

        [$sourceType, $filePath, $fileSize, $externalUrl] = $this->resolvePayloadFiles($data, $file, $resource);

        if ($sourceType === 'link' && !empty($resource['file_path']) && $filePath === $resource['file_path']) {
            FileStorage::delete($resource['file_path']);
            $filePath = null;
            $fileSize = null;
        }

        if ($sourceType === 'upload' && !$filePath) {
            throw new \RuntimeException('Debes conservar o subir un archivo para este recurso.');
        }

        $this->execute(
            'UPDATE admin_resources
             SET title = :title,
                 resource_type = :resource_type,
                 description = :description,
                 source_type = :source_type,
                 file_path = :file_path,
                 external_url = :external_url,
                 file_size = :file_size,
                 is_active = :is_active,
                 updated_at = NOW()
             WHERE id = :id',
            [
                'title' => trim((string) $data['title']),
                'resource_type' => trim((string) $data['resource_type']),
                'description' => trim((string) ($data['description'] ?? '')),
                'source_type' => $sourceType,
                'file_path' => $filePath,
                'external_url' => $externalUrl,
                'file_size' => $fileSize,
                'is_active' => !empty($data['is_active']) ? 1 : 0,
                'id' => $id,
            ]
        );
    }

    public function deleteResource(int $id): void
    {
        $resource = $this->find($id);

        if (!$resource) {
            throw new \RuntimeException('Recurso institucional no encontrado.', 404);
        }

        FileStorage::delete($resource['file_path']);
        $this->execute('DELETE FROM admin_resources WHERE id = :id', ['id' => $id]);
    }

    private function resolvePayloadFiles(array $data, ?array $file = null, ?array $resource = null): array
    {
        $sourceType = trim((string) ($data['source_type'] ?? ($resource['source_type'] ?? 'upload')));
        $filePath = $resource['file_path'] ?? null;
        $fileSize = isset($resource['file_size']) ? (int) $resource['file_size'] : null;
        $externalUrl = trim((string) ($data['external_url'] ?? ($resource['external_url'] ?? '')));

        if ($sourceType === 'upload' && $file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $filePath = FileStorage::store(
                $file,
                'storage/uploads/admin-resources',
                [
                    'application/pdf',
                    'application/zip',
                    'application/vnd.ms-powerpoint',
                    'application/vnd.ms-excel',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                    'image/jpeg',
                    'image/png',
                    'image/webp',
                ],
                30
            );

            $fileSize = filesize(public_path($filePath));

            if ($resource && !empty($resource['file_path'])) {
                FileStorage::delete($resource['file_path']);
            }
        }

        if ($sourceType === 'upload') {
            $externalUrl = null;
        }

        if ($sourceType === 'link') {
            $filePath = $resource['file_path'] ?? null;
        }

        return [$sourceType, $filePath, $fileSize, $externalUrl];
    }
}
