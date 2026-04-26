<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Exam;
use App\Services\CertificateService;

final class ExamController extends Controller
{
    public function show(Request $request, string $slug): string
    {
        $course = (new Course())->findBySlug($slug, (int) user()['id']);

        if (!$course || empty($course['enrollment'])) {
            throw new \RuntimeException('No tienes acceso a este examen.', 403);
        }

        if ((float) $course['enrollment']['progress_percent'] < 100) {
            $this->redirectWithMessage('/cursos/' . $slug . '/aprender', 'error', 'Debes completar los 6 videos principales antes de presentar el examen.');
        }

        $examModel = new Exam();
        $exam = $examModel->examForCourse((int) $course['id'], true);

        if (!$exam) {
            $this->redirectWithMessage('/cursos/' . $slug . '/aprender', 'error', 'Este curso aún no tiene examen disponible.');
        }

        $summary = $examModel->attemptsSummary((int) $course['id'], (int) user()['id']);

        return $this->render('courses/exam', [
            'title' => 'Examen final: ' . $course['title'],
            'course' => $course,
            'exam' => $exam,
            'summary' => $summary,
        ]);
    }

    public function submit(Request $request, string $slug): string
    {
        $course = (new Course())->findBySlug($slug, (int) user()['id']);

        if (!$course || empty($course['enrollment'])) {
            throw new \RuntimeException('No tienes acceso a este examen.', 403);
        }

        if ((float) $course['enrollment']['progress_percent'] < 100) {
            $this->redirectWithMessage('/cursos/' . $slug . '/aprender', 'error', 'Debes completar el curso antes del examen.');
        }

        $result = (new Exam())->submit((int) $course['id'], (int) user()['id'], (array) $request->input('answers', []));
        $certificate = null;

        if ($result['passed']) {
            $certificate = (new CertificateService())->issueForCourse((int) $course['id'], (int) user()['id']);
        }

        (new ActivityLog())->record(
            (int) user()['id'],
            $result['passed'] ? 'exam_passed' : 'exam_failed',
            'course',
            (int) $course['id'],
            ($result['passed'] ? 'Aprobó' : 'Reprobó') . ' el examen final de ' . $course['title'] . '.',
            $request->ip()
        );

        return $this->render('courses/exam_result', [
            'title' => 'Resultado del examen',
            'course' => $course,
            'result' => $result,
            'certificate' => $certificate,
        ]);
    }
}

