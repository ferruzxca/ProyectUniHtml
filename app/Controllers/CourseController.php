<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Course;

final class CourseController extends Controller
{
    public function catalog(Request $request): string
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'category' => trim((string) $request->query('category', '')),
        ];

        return $this->render('courses/catalog', [
            'title' => 'Catálogo de cursos',
            'courses' => (new Course())->catalog($filters),
            'categories' => (new Category())->listForSelect(),
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, string $slug): string
    {
        $course = (new Course())->findBySlug($slug, is_logged() && has_role('student') ? (int) user()['id'] : null);

        if (!$course) {
            throw new \RuntimeException('Curso no encontrado.', 404);
        }

        if ($course['status'] !== 'published' && (!is_logged() || (!has_role('admin') && (int) ($course['teacher_id'] ?? 0) !== (int) user()['id']))) {
            throw new \RuntimeException('Curso no disponible.', 404);
        }

        return $this->render('courses/show', [
            'title' => $course['title'],
            'course' => $course,
        ]);
    }

    public function enroll(Request $request, string $slug): never
    {
        $course = (new Course())->findBySlug($slug, (int) user()['id']);

        if (!$course || $course['status'] !== 'published') {
            $this->redirectWithMessage('/catalogo', 'error', 'No fue posible inscribirte en ese curso.');
        }

        (new Course())->enroll((int) $course['id'], (int) user()['id']);
        (new ActivityLog())->record((int) user()['id'], 'course_enrolled', 'course', (int) $course['id'], 'Se inscribió al curso ' . $course['title'] . '.', $request->ip());

        $this->redirectWithMessage('/cursos/' . $slug . '/aprender', 'success', 'Inscripción completada. Ya puedes comenzar el curso.');
    }

    public function learn(Request $request, string $slug): string
    {
        $course = (new Course())->learnPayload($slug, (int) user()['id']);

        if (!$course) {
            throw new \RuntimeException('No tienes acceso a este curso.', 403);
        }

        $selectedVideoId = (int) $request->query('video', (int) ($course['enrollment']['last_video_id'] ?? 0));
        $selectedVideo = null;
        $selectedVideoIndex = null;

        foreach ($course['all_videos'] as $index => $video) {
            if ($selectedVideoId > 0 && (int) $video['id'] === $selectedVideoId) {
                $selectedVideo = $video;
                $selectedVideoIndex = $index;
                break;
            }
        }

        if (!$selectedVideo) {
            $selectedVideo = $this->defaultLearningVideo($course);
            $selectedVideoIndex = $selectedVideo ? $this->videoIndex($course['all_videos'], (int) $selectedVideo['id']) : null;
        }

        if ($selectedVideo && !$this->canAccessLearningVideo($course, $selectedVideo)) {
            $selectedVideo = $this->defaultLearningVideo($course);
            $selectedVideoIndex = $selectedVideo ? $this->videoIndex($course['all_videos'], (int) $selectedVideo['id']) : null;
        }

        return $this->render('courses/learn', [
            'title' => 'Aprender: ' . $course['title'],
            'course' => $course,
            'selectedVideo' => $selectedVideo,
            'nextVideo' => $selectedVideoIndex !== null ? ($course['all_videos'][$selectedVideoIndex + 1] ?? null) : null,
            'autoplay' => (bool) $request->query('autoplay', false),
        ]);
    }

    public function updateProgress(Request $request, string $slug): never
    {
        $course = (new Course())->findBySlug($slug, (int) user()['id']);

        if (!$course || empty($course['enrollment'])) {
            throw new \RuntimeException('No tienes acceso a este curso.', 403);
        }

        try {
            $progress = (new Course())->updateProgress(
                (int) $course['id'],
                (int) user()['id'],
                (int) $request->input('video_id'),
                max(0, (int) $request->input('last_position_seconds', 0)),
                (bool) $request->input('completed'),
                max(0, (int) $request->input('duration_seconds', 0))
            );
        } catch (\Throwable $exception) {
            if ($request->expectsJson()) {
                $status = $exception->getCode();
                $status = is_int($status) && $status >= 400 && $status < 600 ? $status : 422;
                Response::json(['error' => $exception->getMessage()], $status);
            }

            $this->redirectWithMessage('/cursos/' . $slug . '/aprender', 'error', $exception instanceof \RuntimeException ? $exception->getMessage() : 'No fue posible actualizar tu avance.');
        }

        (new ActivityLog())->record((int) user()['id'], 'lesson_progress', 'course', (int) $course['id'], 'Actualizó su avance en ' . $course['title'] . '.', $request->ip());

        if ($request->expectsJson()) {
            Response::json($progress);
        }

        $this->redirectWithMessage('/cursos/' . $slug . '/aprender', 'success', 'Se actualizó tu avance.');
    }

    public function myCourses(Request $request): string
    {
        return $this->render('student/history', [
            'title' => 'Mis cursos',
            'courses' => (new Course())->studentCourses((int) user()['id']),
        ]);
    }

    private function canAccessLearningVideo(array $course, array $video): bool
    {
        if (($video['video_type'] ?? 'main') !== 'main') {
            return true;
        }

        foreach ($course['main_videos'] as $previousVideo) {
            if ((int) $previousVideo['order_index'] >= (int) $video['order_index']) {
                break;
            }

            if (empty($course['progress_by_video'][$previousVideo['id']]['completed_at'])) {
                return false;
            }
        }

        return true;
    }

    private function defaultLearningVideo(array $course): ?array
    {
        foreach ($course['main_videos'] as $video) {
            if (!$this->canAccessLearningVideo($course, $video)) {
                continue;
            }

            if (empty($course['progress_by_video'][$video['id']]['completed_at'])) {
                return $video;
            }
        }

        foreach ($course['main_videos'] as $video) {
            if ($this->canAccessLearningVideo($course, $video)) {
                return $video;
            }
        }

        return $course['all_videos'][0] ?? null;
    }

    private function videoIndex(array $videos, int $videoId): ?int
    {
        foreach ($videos as $index => $video) {
            if ((int) $video['id'] === $videoId) {
                return $index;
            }
        }

        return null;
    }
}
