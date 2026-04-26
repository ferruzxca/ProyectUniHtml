<?php

declare(strict_types=1);

namespace App\Models;

final class Certificate extends BaseModel
{
    public function findByCourseStudent(int $courseId, int $studentId): ?array
    {
        return $this->fetchOne(
            'SELECT * FROM certificates WHERE course_id = :course_id AND student_id = :student_id LIMIT 1',
            ['course_id' => $courseId, 'student_id' => $studentId]
        );
    }

    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO certificates (
                course_id, student_id, teacher_id, enrollment_id, folio, file_path, issued_at, created_at, updated_at
             ) VALUES (
                :course_id, :student_id, :teacher_id, :enrollment_id, :folio, :file_path, NOW(), NOW(), NOW()
             )',
            $data
        );
    }

    public function findByFolio(string $folio): ?array
    {
        return $this->fetchOne(
            'SELECT cert.*, c.title AS course_title, c.slug AS course_slug,
                    CONCAT(s.first_name, " ", s.last_name) AS student_name,
                    CONCAT(t.first_name, " ", t.last_name) AS teacher_name
             FROM certificates cert
             INNER JOIN courses c ON c.id = cert.course_id
             INNER JOIN users s ON s.id = cert.student_id
             INNER JOIN users t ON t.id = cert.teacher_id
             WHERE cert.folio = :folio
             LIMIT 1',
            ['folio' => $folio]
        );
    }

    public function studentCertificates(int $studentId): array
    {
        return $this->fetchAll(
            'SELECT cert.*, c.title AS course_title, c.slug AS course_slug,
                    CONCAT(t.first_name, " ", t.last_name) AS teacher_name
             FROM certificates cert
             INNER JOIN courses c ON c.id = cert.course_id
             INNER JOIN users t ON t.id = cert.teacher_id
             WHERE cert.student_id = :student_id
             ORDER BY cert.issued_at DESC',
            ['student_id' => $studentId]
        );
    }

    public function recent(int $limit = 10): array
    {
        return $this->fetchAll(
            'SELECT cert.*, c.title AS course_title,
                    CONCAT(s.first_name, " ", s.last_name) AS student_name
             FROM certificates cert
             INNER JOIN courses c ON c.id = cert.course_id
             INNER JOIN users s ON s.id = cert.student_id
             ORDER BY cert.issued_at DESC
             LIMIT ' . max(1, (int) $limit)
        );
    }

    public function allIssued(): array
    {
        return $this->fetchAll(
            'SELECT cert.*, c.title AS course_title,
                    CONCAT(s.first_name, " ", s.last_name) AS student_name,
                    CONCAT(t.first_name, " ", t.last_name) AS teacher_name
             FROM certificates cert
             INNER JOIN courses c ON c.id = cert.course_id
             INNER JOIN users s ON s.id = cert.student_id
             INNER JOIN users t ON t.id = cert.teacher_id
             ORDER BY cert.issued_at DESC'
        );
    }
}

