<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Models\ActivityLog;
use App\Models\AdminResource;
use App\Models\Category;
use App\Models\Course;
use App\Models\Exam;
use App\Services\CourseSetupService;

final class TeacherCourseController extends Controller
{
    public function index(Request $request): string
    {
        return $this->render('teacher/courses_index', [
            'title' => 'Cursos del profesor',
            'courses' => (new Course())->teacherCourses((int) user()['id']),
        ]);
    }

    public function create(Request $request): string
    {
        return $this->render('teacher/course_form', [
            'title' => 'Crear curso',
            'categories' => (new Category())->listForSelect(),
            'course' => null,
            'institutionalResources' => (new AdminResource())->activeForCourseCreation(),
        ]);
    }

    public function store(Request $request): never
    {
        $input = $request->input();
        $workflow = new CourseSetupService();
        $input['attempts_allowed'] = $workflow->courseAttemptsAllowed($input);
        $errors = array_merge_recursive(
            $this->validateCoursePayload($input),
            $workflow->validateCreationPayload($input, $_FILES, $workflow->requestedStatus($input) === 'published')
        );

        if ($errors) {
            Session::keepInput($input);
            Session::flash('errors', $errors);
            $this->redirectWithMessage('/profesor/cursos/nuevo', 'error', 'Completa los datos del curso.');
        }

        $input['teacher_id'] = (int) user()['id'];
        $input['status'] = 'draft';
        $courseId = 0;

        try {
            $courseId = (new Course())->create($input, $request->file('cover'));
            $workflow->applyCreationContent($courseId, (int) user()['id'], $input, $_FILES);
        } catch (\Throwable $exception) {
            Session::keepInput($input);
            if ($courseId > 0) {
                $this->redirectWithMessage('/profesor/cursos/' . $courseId . '/editar', 'error', $this->uploadErrorMessage($exception, 'Se creó el curso base, pero faltó guardar parte del contenido inicial.'));
            }

            $this->redirectWithMessage('/profesor/cursos/nuevo', 'error', $this->uploadErrorMessage($exception, 'No fue posible crear el curso.'));
        }

        (new ActivityLog())->record((int) user()['id'], 'course_created', 'course', $courseId, 'Creó un nuevo curso.', $request->ip());

        $message = $workflow->requestedStatus($input) === 'published'
            ? 'Curso creado y publicado. Ya es visible para los alumnos.'
            : 'Curso creado correctamente. Puedes seguir afinando videos, materiales y examen.';

        $this->redirectWithMessage('/profesor/cursos/' . $courseId . '/editar', 'success', $message);
    }

    public function edit(Request $request, int $id): string
    {
        $course = (new Course())->findById($id);

        if (!$course || (int) $course['teacher_id'] !== (int) user()['id']) {
            throw new \RuntimeException('Curso no encontrado.', 404);
        }

        return $this->render('teacher/course_edit', [
            'title' => 'Editar curso',
            'course' => $course,
            'categories' => (new Category())->listForSelect(),
            'institutionalResources' => (new AdminResource())->activeForCourseCreation(8),
        ]);
    }

    public function update(Request $request, int $id): never
    {
        $input = $request->input();
        $errors = $this->validateCoursePayload($input);

        if ($errors) {
            Session::keepInput($input);
            Session::flash('errors', $errors);
            $this->redirectWithMessage('/profesor/cursos/' . $id . '/editar', 'error', 'Revisa los datos del curso.');
        }

        try {
            (new Course())->updateCourse($id, (int) user()['id'], $input, $request->file('cover'));
        } catch (\Throwable $exception) {
            Session::keepInput($input);
            $this->redirectWithMessage('/profesor/cursos/' . $id . '/editar', 'error', $this->uploadErrorMessage($exception, 'No fue posible actualizar el curso.'));
        }

        (new ActivityLog())->record((int) user()['id'], 'course_updated', 'course', $id, 'Actualizó los datos del curso.', $request->ip());

        $this->redirectWithMessage('/profesor/cursos/' . $id . '/editar', 'success', 'Curso actualizado correctamente.');
    }

    public function saveMainVideos(Request $request, int $id): never
    {
        try {
            (new Course())->saveMainVideos($id, (int) user()['id'], $request->input(), $_FILES);
        } catch (\Throwable $exception) {
            $this->redirectWithMessage('/profesor/cursos/' . $id . '/editar', 'error', $this->uploadErrorMessage($exception, 'No fue posible guardar los videos principales.'));
        }

        (new ActivityLog())->record((int) user()['id'], 'course_videos_updated', 'course', $id, 'Actualizó los 6 videos principales del curso.', $request->ip());

        $this->redirectWithMessage('/profesor/cursos/' . $id . '/editar', 'success', 'Videos principales guardados.');
    }

    public function storeSupplementalVideo(Request $request, int $id): never
    {
        $payload = $request->input();
        $errors = Validator::validate($payload, [
            'title' => 'required|min:3|max:180',
            'duration_minutes' => 'required|integer',
        ]);

        if (($payload['source_type'] ?? 'external') === 'external') {
            $urlErrors = Validator::validate($payload, ['external_url' => 'required|url']);
            $errors = array_merge_recursive($errors, $urlErrors);
        }

        if ($errors) {
            Session::flash('errors', $errors);
            $this->redirectWithMessage('/profesor/cursos/' . $id . '/editar', 'error', 'No fue posible guardar el video adicional.');
        }

        try {
            (new Course())->storeSupplementalVideo($id, (int) user()['id'], $payload, $_FILES);
        } catch (\Throwable $exception) {
            $this->redirectWithMessage('/profesor/cursos/' . $id . '/editar', 'error', $this->uploadErrorMessage($exception, 'No fue posible guardar el video adicional.'));
        }

        (new ActivityLog())->record((int) user()['id'], 'course_extra_video_created', 'course', $id, 'Agregó un video adicional al curso.', $request->ip());

        $this->redirectWithMessage('/profesor/cursos/' . $id . '/editar', 'success', 'Video adicional agregado.');
    }

    public function updateSupplementalVideo(Request $request, int $id, int $videoId): never
    {
        try {
            (new Course())->updateSupplementalVideo($id, (int) user()['id'], $videoId, $request->input(), $_FILES);
        } catch (\Throwable $exception) {
            $this->redirectWithMessage('/profesor/cursos/' . $id . '/editar', 'error', $this->uploadErrorMessage($exception, 'No fue posible actualizar el video adicional.'));
        }

        (new ActivityLog())->record((int) user()['id'], 'course_extra_video_updated', 'course_video', $videoId, 'Actualizó un video adicional.', $request->ip());

        $this->redirectWithMessage('/profesor/cursos/' . $id . '/editar', 'success', 'Video adicional actualizado.');
    }

    public function deleteSupplementalVideo(Request $request, int $id, int $videoId): never
    {
        (new Course())->deleteSupplementalVideo($id, (int) user()['id'], $videoId);
        (new ActivityLog())->record((int) user()['id'], 'course_extra_video_deleted', 'course_video', $videoId, 'Eliminó un video adicional.', $request->ip());

        $this->redirectWithMessage('/profesor/cursos/' . $id . '/editar', 'success', 'Video adicional eliminado.');
    }

    public function reorderSupplementalVideos(Request $request, int $id): never
    {
        $orderedIds = $request->input('ordered_ids', []);
        $videoPositions = (array) $request->input('video_positions', []);

        if ($videoPositions) {
            asort($videoPositions, SORT_NUMERIC);
            $orderedIds = array_map('intval', array_keys($videoPositions));
        }

        if (is_string($orderedIds)) {
            $orderedIds = array_filter(array_map('intval', explode(',', $orderedIds)));
        }

        (new Course())->reorderSupplementalVideos($id, (int) user()['id'], (array) $orderedIds);
        (new ActivityLog())->record((int) user()['id'], 'course_extra_videos_reordered', 'course', $id, 'Reordenó videos adicionales.', $request->ip());

        if ($request->expectsJson()) {
            Response::json(['ok' => true]);
        }

        $this->redirectWithMessage('/profesor/cursos/' . $id . '/editar', 'success', 'Orden de videos actualizado.');
    }

    public function storeMaterial(Request $request, int $id): never
    {
        $title = trim((string) $request->input('title', ''));

        if ($title === '') {
            $this->redirectWithMessage('/profesor/cursos/' . $id . '/editar', 'error', 'Debes indicar el nombre del material.');
        }

        try {
            (new Course())->storeMaterial($id, (int) user()['id'], $title, (array) $request->file('material_file'));
        } catch (\Throwable $exception) {
            $this->redirectWithMessage('/profesor/cursos/' . $id . '/editar', 'error', $this->uploadErrorMessage($exception, 'No fue posible cargar el material.'));
        }

        (new ActivityLog())->record((int) user()['id'], 'course_material_uploaded', 'course', $id, 'Subió un material descargable.', $request->ip());

        $this->redirectWithMessage('/profesor/cursos/' . $id . '/editar', 'success', 'Material cargado correctamente.');
    }

    public function deleteMaterial(Request $request, int $id, int $materialId): never
    {
        (new Course())->deleteMaterial($id, (int) user()['id'], $materialId);
        (new ActivityLog())->record((int) user()['id'], 'course_material_deleted', 'course_material', $materialId, 'Eliminó un material del curso.', $request->ip());

        $this->redirectWithMessage('/profesor/cursos/' . $id . '/editar', 'success', 'Material eliminado.');
    }

    public function saveExam(Request $request, int $id): never
    {
        $payload = [
            'title' => (string) $request->input('title', 'Examen final'),
            'description' => (string) $request->input('description', ''),
            'attempts_allowed' => (int) $request->input('attempts_allowed', 1),
            'questions' => array_values((array) $request->input('questions', [])),
        ];

        try {
            (new Exam())->saveExam($id, (int) user()['id'], $payload);
        } catch (\Throwable $exception) {
            $this->redirectWithMessage('/profesor/cursos/' . $id . '/editar', 'error', $this->uploadErrorMessage($exception, 'No fue posible guardar el examen final.'));
        }

        (new ActivityLog())->record((int) user()['id'], 'course_exam_saved', 'course', $id, 'Configuró el examen final del curso.', $request->ip());

        $this->redirectWithMessage('/profesor/cursos/' . $id . '/editar', 'success', 'Examen final guardado.');
    }

    public function changeStatus(Request $request, int $id): never
    {
        $status = trim((string) $request->input('status', 'draft'));

        try {
            (new Course())->changeStatus($id, (int) user()['id'], $status);
        } catch (\Throwable $exception) {
            $this->redirectWithMessage('/profesor/cursos/' . $id . '/editar', 'error', $this->uploadErrorMessage($exception, 'No fue posible actualizar el estado del curso.'));
        }

        (new ActivityLog())->record((int) user()['id'], 'course_status_changed', 'course', $id, 'Cambió el estado del curso a ' . $status . '.', $request->ip());

        $this->redirectWithMessage('/profesor/cursos/' . $id . '/editar', 'success', 'Estado del curso actualizado.');
    }

    private function validateCoursePayload(array $input): array
    {
        return Validator::validate($input, [
            'category_id' => 'required|integer',
            'title' => 'required|min:5|max:180',
            'subtitle' => 'required|min:5|max:220',
            'description' => 'required|min:30',
            'estimated_duration' => 'required|min:3|max:80',
        ]);
    }

    private function uploadErrorMessage(\Throwable $exception, string $fallback): string
    {
        return $exception instanceof \RuntimeException ? $exception->getMessage() : $fallback;
    }
}
