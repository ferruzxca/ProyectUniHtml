<?php

declare(strict_types=1);

namespace App\Models;

final class Category extends BaseModel
{
    public function all(): array
    {
        return $this->fetchAll(
            'SELECT c.*, COUNT(cr.id) AS total_courses
             FROM categories c
             LEFT JOIN courses cr ON cr.category_id = c.id
             GROUP BY c.id
             ORDER BY c.name ASC'
        );
    }

    public function listForSelect(): array
    {
        return $this->fetchAll('SELECT id, name, slug FROM categories ORDER BY name ASC');
    }

    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO categories (name, slug, description, color, icon, created_at, updated_at)
             VALUES (:name, :slug, :description, :color, :icon, NOW(), NOW())',
            [
                'name' => trim($data['name']),
                'slug' => slugify(trim($data['name'])),
                'description' => trim((string) ($data['description'] ?? '')),
                'color' => trim((string) ($data['color'] ?? '#7c3aed')),
                'icon' => trim((string) ($data['icon'] ?? 'Nube')),
            ]
        );
    }

    public function updateCategory(int $id, array $data): void
    {
        $this->execute(
            'UPDATE categories
             SET name = :name,
                 slug = :slug,
                 description = :description,
                 color = :color,
                 icon = :icon,
                 updated_at = NOW()
             WHERE id = :id',
            [
                'name' => trim($data['name']),
                'slug' => slugify(trim($data['name'])),
                'description' => trim((string) ($data['description'] ?? '')),
                'color' => trim((string) ($data['color'] ?? '#7c3aed')),
                'icon' => trim((string) ($data['icon'] ?? 'Nube')),
                'id' => $id,
            ]
        );
    }

    public function deleteCategory(int $id): void
    {
        $courseCount = (int) $this->fetchValue('SELECT COUNT(*) FROM courses WHERE category_id = :id', ['id' => $id]);

        if ($courseCount > 0) {
            throw new \RuntimeException('No puedes eliminar una categoría con cursos asociados.');
        }

        $this->execute('DELETE FROM categories WHERE id = :id', ['id' => $id]);
    }
}

