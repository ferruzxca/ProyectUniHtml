<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Certificate;
use App\Models\Course;
use App\Support\SimplePdf;

final class CertificateService
{
    public function issueForCourse(int $courseId, int $studentId): array
    {
        $certificateModel = new Certificate();
        $existing = $certificateModel->findByCourseStudent($courseId, $studentId);

        if ($existing) {
            return $existing;
        }

        $course = (new Course())->findById($courseId);
        $enrollment = (new Course())->enrollmentFor($courseId, $studentId);

        if (!$course || !$enrollment || $enrollment['status'] !== 'passed') {
            throw new \RuntimeException('El certificado solo puede emitirse para cursos aprobados.');
        }

        $folio = 'UNV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $filename = 'certificado_' . strtolower($folio) . '.pdf';
        $relativePath = 'storage/certificates/' . $filename;
        $absolutePath = public_path($relativePath);

        $this->ensureDirectory($absolutePath);
        $this->renderCertificatePdf($absolutePath, [
            'folio' => $folio,
            'student_name' => $this->studentName($studentId),
            'course_title' => $course['title'],
            'teacher_name' => $course['teacher_name'] ?? 'Profesor asignado',
            'issued_date' => format_date(date('Y-m-d')),
        ]);

        $certificateId = $certificateModel->create([
            'course_id' => $courseId,
            'student_id' => $studentId,
            'teacher_id' => (int) $course['teacher_id'],
            'enrollment_id' => (int) $enrollment['id'],
            'folio' => $folio,
            'file_path' => $relativePath,
        ]);

        return $certificateModel->findByFolio($folio) + ['id' => $certificateId];
    }

    public function renderPracticeCertificate(
        string $relativePath,
        string $folio,
        string $studentName,
        string $courseTitle,
        string $teacherName,
        ?string $issuedDate = null
    ): string {
        $absolutePath = public_path($relativePath);
        $this->ensureDirectory($absolutePath);
        $this->renderCertificatePdf($absolutePath, [
            'folio' => $folio,
            'student_name' => $studentName,
            'course_title' => $courseTitle,
            'teacher_name' => $teacherName,
            'issued_date' => $issuedDate ?: format_date(date('Y-m-d')),
        ]);

        return $relativePath;
    }

    private function studentName(int $studentId): string
    {
        $user = (new \App\Models\User())->findById($studentId);

        return trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
    }

    private function ensureDirectory(string $absolutePath): void
    {
        if (!is_dir(dirname($absolutePath))) {
            mkdir(dirname($absolutePath), 0775, true);
        }
    }

    private function renderCertificatePdf(string $absolutePath, array $payload): void
    {
        $pdf = new SimplePdf();
        $pdf->addPage();
        $pdf->rect(0, 0, 595.28, 841.89, '060713');
        $pdf->rect(18, 18, 559.28, 805.89, '0F1224');
        $pdf->rect(34, 34, 527.28, 773.89, '15192F');
        $pdf->rect(34, 34, 527.28, 16, 'F72585');
        $pdf->rect(34, 792, 527.28, 16, '8B5CF6');
        $pdf->rect(54, 72, 180, 28, '1C2142');
        $pdf->rect(362, 72, 180, 28, '1C2142');
        $pdf->text(82, 91, 'ACREDITACION OFICIAL', 12, 'F9A8D4');
        $pdf->text(394, 91, $payload['folio'], 12, 'A5F3FC');
        $pdf->textCentered(136, 'CERTIFICADO DE ACREDITACION', 28, 'FFE4F3');
        $pdf->textCentered(176, 'UniVNube reconoce el logro academico de', 16, 'D9E4F2');
        $pdf->textCentered(262, mb_strtoupper($payload['student_name']), 30, 'FFFFFF');
        $pdf->line(132, 280, 462, 280, 1.5, 'F472B6');
        $pdf->textCentered(326, 'por concluir satisfactoriamente el programa', 15, 'D7DDEA');
        $pdf->textCentered(370, $payload['course_title'], 24, '67E8F9');
        $pdf->textCentered(410, 'con evaluacion final aprobatoria y acreditacion oficial.', 14, 'D7DDEA');

        $pdf->rect(62, 462, 146, 92, '1C2142');
        $pdf->rect(224, 462, 146, 92, '1A2441');
        $pdf->rect(386, 462, 146, 92, '192747');
        $pdf->text(78, 488, 'Profesor', 12, 'F9A8D4');
        $pdf->text(78, 520, $payload['teacher_name'], 13, 'FFFFFF');
        $pdf->text(242, 488, 'Fecha', 12, 'F9A8D4');
        $pdf->text(242, 520, $payload['issued_date'], 13, 'FFFFFF');
        $pdf->text(404, 488, 'Folio', 12, 'F9A8D4');
        $pdf->text(404, 520, $payload['folio'], 13, 'FFFFFF');

        $pdf->line(82, 664, 264, 664, 1.2, 'FFFFFF');
        $pdf->line(330, 664, 512, 664, 1.2, 'FFFFFF');
        $pdf->text(112, 688, 'Firma institucional', 14, 'D9E4F2');
        $pdf->text(384, 688, 'Control academico', 14, 'D9E4F2');
        $pdf->rect(62, 728, 470, 40, '181C33');
        $pdf->textCentered(752, config('app.name') . ' | excelencia academica digital', 13, '9FB2CC');
        $pdf->save($absolutePath);
    }
}
