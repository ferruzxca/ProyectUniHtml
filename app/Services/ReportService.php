<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BaseModel;

final class ReportService extends BaseModel
{
    public function export(string $type): array
    {
        [$filename, $headers, $rows] = match ($type) {
            'usuarios' => $this->usersReport(),
            'cursos' => $this->coursesReport(),
            'certificados' => $this->certificatesReport(),
            default => $this->progressReport(),
        };

        $path = storage_path('exports/' . $filename);
        $handle = fopen($path, 'wb');

        if ($handle === false) {
            throw new \RuntimeException('No fue posible generar el reporte.');
        }

        fputcsv($handle, $headers);
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        fclose($handle);

        return ['path' => $path, 'filename' => $filename];
    }

    private function usersReport(): array
    {
        $rows = $this->fetchAll(
            'SELECT CONCAT(u.first_name, " ", u.last_name) AS nombre, u.email, r.name AS rol, u.status, u.created_at
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             ORDER BY u.created_at DESC'
        );

        return ['reporte_usuarios.csv', ['Nombre', 'Correo', 'Rol', 'Estado', 'Alta'], $rows];
    }

    private function coursesReport(): array
    {
        $rows = $this->fetchAll(
            'SELECT c.title, cat.name AS categoria, CONCAT(u.first_name, " ", u.last_name) AS profesor,
                    c.status, COUNT(e.id) AS alumnos, c.created_at
             FROM courses c
             INNER JOIN categories cat ON cat.id = c.category_id
             INNER JOIN users u ON u.id = c.teacher_id
             LEFT JOIN enrollments e ON e.course_id = c.id
             GROUP BY c.id
             ORDER BY c.created_at DESC'
        );

        return ['reporte_cursos.csv', ['Curso', 'Categoria', 'Profesor', 'Estado', 'Alumnos', 'Creado'], $rows];
    }

    private function certificatesReport(): array
    {
        $rows = $this->fetchAll(
            'SELECT cert.folio, CONCAT(s.first_name, " ", s.last_name) AS estudiante,
                    c.title AS curso, CONCAT(t.first_name, " ", t.last_name) AS profesor, cert.issued_at
             FROM certificates cert
             INNER JOIN users s ON s.id = cert.student_id
             INNER JOIN users t ON t.id = cert.teacher_id
             INNER JOIN courses c ON c.id = cert.course_id
             ORDER BY cert.issued_at DESC'
        );

        return ['reporte_certificados.csv', ['Folio', 'Estudiante', 'Curso', 'Profesor', 'Emitido'], $rows];
    }

    private function progressReport(): array
    {
        $rows = $this->fetchAll(
            'SELECT CONCAT(u.first_name, " ", u.last_name) AS estudiante, c.title AS curso,
                    e.progress_percent, e.status, e.updated_at
             FROM enrollments e
             INNER JOIN users u ON u.id = e.student_id
             INNER JOIN courses c ON c.id = e.course_id
             ORDER BY e.updated_at DESC'
        );

        return ['reporte_progreso.csv', ['Estudiante', 'Curso', 'Avance', 'Estado', 'Actualizado'], $rows];
    }
}

