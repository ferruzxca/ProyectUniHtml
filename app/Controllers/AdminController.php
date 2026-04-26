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
use App\Models\ApkVersion;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\User;
use App\Services\CourseSetupService;
use App\Services\DashboardService;
use App\Services\ReportService;
use App\Models\Exam;

final class AdminController extends Controller
{
    public function dashboard(Request $request): string
    {
        return $this->render('admin/dashboard', [
            'title' => 'Panel administrativo',
            'overview' => (new DashboardService())->adminOverview(),
        ]);
    }

    public function users(Request $request): string
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'role' => trim((string) $request->query('role', '')),
            'status' => trim((string) $request->query('status', '')),
        ];

        $userModel = new User();

        return $this->render('admin/users', [
            'title' => 'Gestión de usuarios',
            'users' => $users = $userModel->allForAdmin($filters),
            'roles' => $userModel->roles(),
            'filters' => $filters,
            'summary' => $this->userSummary($users),
        ]);
    }

    public function courses(Request $request): string
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'status' => trim((string) $request->query('status', '')),
            'teacher_id' => trim((string) $request->query('teacher_id', '')),
            'category_id' => trim((string) $request->query('category_id', '')),
        ];

        $courseModel = new Course();
        $teacherOptions = (new User())->teacherOptions();
        $courses = $courseModel->adminCourses($filters);

        return $this->render('admin/courses', [
            'title' => 'Cursos globales',
            'courses' => $courses,
            'categories' => (new Category())->listForSelect(),
            'teachers' => $teacherOptions,
            'filters' => $filters,
            'stats' => [
                'total' => count($courses),
                'published' => count(array_filter($courses, static fn (array $course): bool => $course['status'] === 'published')),
                'draft' => count(array_filter($courses, static fn (array $course): bool => $course['status'] === 'draft')),
                'archived' => count(array_filter($courses, static fn (array $course): bool => $course['status'] === 'archived')),
            ],
            'institutionalResources' => (new AdminResource())->activeForCourseCreation(8),
        ]);
    }

    public function storeCourse(Request $request): never
    {
        $input = $request->input();
        $workflow = new CourseSetupService();
        $input['attempts_allowed'] = $workflow->courseAttemptsAllowed($input);
        $errors = array_merge_recursive(
            $this->validateCoursePayload($input, true),
            $workflow->validateCreationPayload($input, $_FILES, $workflow->requestedStatus($input) === 'published')
        );

        if ($errors) {
            Session::keepInput($input);
            Session::flash('errors', $errors);
            $this->redirectWithMessage('/admin/cursos', 'error', 'Completa correctamente la información del curso.');
        }

        $courseId = 0;
        $input['status'] = 'draft';

        try {
            $courseId = (new Course())->create($input, $request->file('cover'));
            $workflow->applyCreationContent($courseId, (int) $input['teacher_id'], $input, $_FILES);
        } catch (\Throwable $exception) {
            Session::keepInput($input);

            if ($courseId > 0) {
                $this->redirectWithMessage('/admin/cursos/' . $courseId . '/editar', 'error', $this->uploadErrorMessage($exception, 'Se creó el curso base, pero faltó guardar parte del contenido inicial.'));
            }

            $this->redirectWithMessage('/admin/cursos', 'error', $this->uploadErrorMessage($exception, 'No fue posible crear el curso.'));
        }

        (new ActivityLog())->record((int) user()['id'], 'admin_course_created', 'course', $courseId, 'Creó un curso desde el panel global.', $request->ip());

        $message = $workflow->requestedStatus($input) === 'published'
            ? 'Curso creado y publicado. Ya es visible para los alumnos.'
            : 'Curso creado correctamente. Ya puedes gestionar el contenido completo.';

        $this->redirectWithMessage('/admin/cursos/' . $courseId . '/editar', 'success', $message);
    }

    public function editCourse(Request $request, int $id): string
    {
        $course = (new Course())->findById($id);

        if (!$course) {
            throw new \RuntimeException('Curso no encontrado.', 404);
        }

        return $this->render('teacher/course_edit', [
            'title' => 'Gestión integral del curso',
            'course' => $course,
            'categories' => (new Category())->listForSelect(),
            'teacherOptions' => (new User())->teacherOptions(),
            'editorBasePath' => 'admin/cursos',
            'dashboardTitle' => 'Control total del curso',
            'institutionalResources' => (new AdminResource())->activeForCourseCreation(8),
        ]);
    }

    public function updateCourse(Request $request, int $id): never
    {
        $input = $request->input();
        $errors = $this->validateCoursePayload($input, true);

        if ($errors) {
            Session::keepInput($input);
            Session::flash('errors', $errors);
            $this->redirectWithMessage('/admin/cursos/' . $id . '/editar', 'error', 'Revisa la información del curso.');
        }

        try {
            (new Course())->updateCourseAsAdmin($id, $input, $request->file('cover'));
        } catch (\Throwable $exception) {
            Session::keepInput($input);
            $this->redirectWithMessage('/admin/cursos/' . $id . '/editar', 'error', $this->uploadErrorMessage($exception, 'No fue posible actualizar el curso.'));
        }

        (new ActivityLog())->record((int) user()['id'], 'admin_course_updated', 'course', $id, 'Actualizó información base del curso.', $request->ip());

        $this->redirectWithMessage('/admin/cursos/' . $id . '/editar', 'success', 'Curso actualizado correctamente.');
    }

    public function deleteCourse(Request $request, int $id): never
    {
        (new Course())->deleteCourseAsAdmin($id);
        (new ActivityLog())->record((int) user()['id'], 'admin_course_deleted', 'course', $id, 'Eliminó un curso desde la gestión global.', $request->ip());

        $this->redirectWithMessage('/admin/cursos', 'success', 'Curso eliminado.');
    }

    public function saveMainVideos(Request $request, int $id): never
    {
        $teacherId = $this->courseTeacherId($id);
        try {
            (new Course())->saveMainVideos($id, $teacherId, $request->input(), $_FILES);
        } catch (\Throwable $exception) {
            $this->redirectWithMessage('/admin/cursos/' . $id . '/editar', 'error', $this->uploadErrorMessage($exception, 'No fue posible guardar los videos principales.'));
        }

        (new ActivityLog())->record((int) user()['id'], 'admin_course_videos_updated', 'course', $id, 'Actualizó los videos principales del curso.', $request->ip());

        $this->redirectWithMessage('/admin/cursos/' . $id . '/editar', 'success', 'Videos principales actualizados.');
    }

    public function storeSupplementalVideo(Request $request, int $id): never
    {
        $payload = $request->input();
        $errors = Validator::validate($payload, [
            'title' => 'required|min:3|max:180',
            'duration_minutes' => 'required|integer',
        ]);

        if (($payload['source_type'] ?? 'external') === 'external') {
            $errors = array_merge_recursive($errors, Validator::validate($payload, ['external_url' => 'required|url']));
        }

        if ($errors) {
            Session::flash('errors', $errors);
            $this->redirectWithMessage('/admin/cursos/' . $id . '/editar', 'error', 'No fue posible agregar el video adicional.');
        }

        try {
            (new Course())->storeSupplementalVideo($id, $this->courseTeacherId($id), $payload, $_FILES);
        } catch (\Throwable $exception) {
            $this->redirectWithMessage('/admin/cursos/' . $id . '/editar', 'error', $this->uploadErrorMessage($exception, 'No fue posible agregar el video adicional.'));
        }

        (new ActivityLog())->record((int) user()['id'], 'admin_course_extra_video_created', 'course', $id, 'Agregó un video adicional al curso.', $request->ip());

        $this->redirectWithMessage('/admin/cursos/' . $id . '/editar', 'success', 'Video adicional agregado.');
    }

    public function updateSupplementalVideo(Request $request, int $id, int $videoId): never
    {
        try {
            (new Course())->updateSupplementalVideo($id, $this->courseTeacherId($id), $videoId, $request->input(), $_FILES);
        } catch (\Throwable $exception) {
            $this->redirectWithMessage('/admin/cursos/' . $id . '/editar', 'error', $this->uploadErrorMessage($exception, 'No fue posible actualizar el video adicional.'));
        }

        (new ActivityLog())->record((int) user()['id'], 'admin_course_extra_video_updated', 'course_video', $videoId, 'Actualizó un video adicional del curso.', $request->ip());

        $this->redirectWithMessage('/admin/cursos/' . $id . '/editar', 'success', 'Video adicional actualizado.');
    }

    public function deleteSupplementalVideo(Request $request, int $id, int $videoId): never
    {
        (new Course())->deleteSupplementalVideo($id, $this->courseTeacherId($id), $videoId);
        (new ActivityLog())->record((int) user()['id'], 'admin_course_extra_video_deleted', 'course_video', $videoId, 'Eliminó un video adicional del curso.', $request->ip());

        $this->redirectWithMessage('/admin/cursos/' . $id . '/editar', 'success', 'Video adicional eliminado.');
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

        (new Course())->reorderSupplementalVideos($id, $this->courseTeacherId($id), (array) $orderedIds);
        (new ActivityLog())->record((int) user()['id'], 'admin_course_extra_videos_reordered', 'course', $id, 'Reordenó videos adicionales del curso.', $request->ip());

        if ($request->expectsJson()) {
            Response::json(['ok' => true]);
        }

        $this->redirectWithMessage('/admin/cursos/' . $id . '/editar', 'success', 'Orden de videos actualizado.');
    }

    public function storeMaterial(Request $request, int $id): never
    {
        $title = trim((string) $request->input('title', ''));

        if ($title === '') {
            $this->redirectWithMessage('/admin/cursos/' . $id . '/editar', 'error', 'Debes indicar un nombre para el material.');
        }

        try {
            (new Course())->storeMaterial($id, $this->courseTeacherId($id), $title, (array) $request->file('material_file'));
        } catch (\Throwable $exception) {
            $this->redirectWithMessage('/admin/cursos/' . $id . '/editar', 'error', $this->uploadErrorMessage($exception, 'No fue posible cargar el material.'));
        }

        (new ActivityLog())->record((int) user()['id'], 'admin_course_material_uploaded', 'course', $id, 'Subió material descargable al curso.', $request->ip());

        $this->redirectWithMessage('/admin/cursos/' . $id . '/editar', 'success', 'Material cargado correctamente.');
    }

    public function deleteMaterial(Request $request, int $id, int $materialId): never
    {
        (new Course())->deleteMaterial($id, $this->courseTeacherId($id), $materialId);
        (new ActivityLog())->record((int) user()['id'], 'admin_course_material_deleted', 'course_material', $materialId, 'Eliminó un material del curso.', $request->ip());

        $this->redirectWithMessage('/admin/cursos/' . $id . '/editar', 'success', 'Material eliminado.');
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
            (new Exam())->saveExam($id, $this->courseTeacherId($id), $payload);
        } catch (\Throwable $exception) {
            $this->redirectWithMessage('/admin/cursos/' . $id . '/editar', 'error', $this->uploadErrorMessage($exception, 'No fue posible guardar el examen final.'));
        }

        (new ActivityLog())->record((int) user()['id'], 'admin_course_exam_saved', 'course', $id, 'Configuró el examen final del curso.', $request->ip());

        $this->redirectWithMessage('/admin/cursos/' . $id . '/editar', 'success', 'Examen guardado.');
    }

    public function changeCourseStatus(Request $request, int $id): never
    {
        $status = trim((string) $request->input('status', 'draft'));

        try {
            (new Course())->changeStatus($id, $this->courseTeacherId($id), $status);
        } catch (\Throwable $exception) {
            $this->redirectWithMessage('/admin/cursos/' . $id . '/editar', 'error', $this->uploadErrorMessage($exception, 'No fue posible actualizar el estado del curso.'));
        }

        (new ActivityLog())->record((int) user()['id'], 'admin_course_status_changed', 'course', $id, 'Cambió el estado del curso a ' . $status . '.', $request->ip());

        $this->redirectWithMessage('/admin/cursos/' . $id . '/editar', 'success', 'Estado del curso actualizado.');
    }

    public function toggleUserStatus(Request $request, int $id): never
    {
        if ($id === (int) user()['id']) {
            $this->redirectWithMessage('/admin/usuarios', 'error', 'No puedes desactivar tu propia cuenta.');
        }

        (new User())->toggleStatus($id);
        (new ActivityLog())->record((int) user()['id'], 'user_status_toggled', 'user', $id, 'Cambió el estado de una cuenta.', $request->ip());

        $this->redirectWithMessage('/admin/usuarios', 'success', 'Estado de usuario actualizado.');
    }

    public function changeUserRole(Request $request, int $id): never
    {
        $role = trim((string) $request->input('role', 'student'));
        (new User())->changeRole($id, $role);
        (new ActivityLog())->record((int) user()['id'], 'user_role_changed', 'user', $id, 'Actualizó el rol de un usuario a ' . $role . '.', $request->ip());

        $this->redirectWithMessage('/admin/usuarios', 'success', 'Rol actualizado correctamente.');
    }

    public function categories(Request $request): string
    {
        return $this->render('admin/categories', [
            'title' => 'Categorías',
            'categories' => (new Category())->all(),
        ]);
    }

    public function storeCategory(Request $request): never
    {
        $input = $request->input();
        $errors = Validator::validate($input, ['name' => 'required|min:3|max:120']);

        if ($errors) {
            Session::flash('errors', $errors);
            $this->redirectWithMessage('/admin/categorias', 'error', 'Debes capturar un nombre válido para la categoría.');
        }

        $categoryId = (new Category())->create($input);
        (new ActivityLog())->record((int) user()['id'], 'category_created', 'category', $categoryId, 'Creó una categoría.', $request->ip());

        $this->redirectWithMessage('/admin/categorias', 'success', 'Categoría creada.');
    }

    public function updateCategory(Request $request, int $id): never
    {
        (new Category())->updateCategory($id, $request->input());
        (new ActivityLog())->record((int) user()['id'], 'category_updated', 'category', $id, 'Actualizó una categoría.', $request->ip());

        $this->redirectWithMessage('/admin/categorias', 'success', 'Categoría actualizada.');
    }

    public function deleteCategory(Request $request, int $id): never
    {
        (new Category())->deleteCategory($id);
        (new ActivityLog())->record((int) user()['id'], 'category_deleted', 'category', $id, 'Eliminó una categoría.', $request->ip());

        $this->redirectWithMessage('/admin/categorias', 'success', 'Categoría eliminada.');
    }

    public function apk(Request $request): string
    {
        $apkModel = new ApkVersion();

        return $this->render('admin/apk', [
            'title' => 'Administración de APK',
            'apk' => $apkModel->current(),
            'history' => $apkModel->history(),
            'overview' => (new DashboardService())->adminOverview(),
        ]);
    }

    public function saveApk(Request $request): never
    {
        $input = $request->input();
        $currentApk = (new ApkVersion())->current();
        $errors = Validator::validate($input, [
            'version' => 'required|min:3|max:60',
            'released_at' => 'required',
        ]);

        if (($input['download_type'] ?? 'link') === 'link') {
            $linkErrors = Validator::validate($input, ['external_url' => 'required|url']);
            $errors = array_merge_recursive($errors, $linkErrors);
        }

        if (($input['download_type'] ?? 'link') === 'file'
            && (($request->file('apk_file')['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK)
            && (($currentApk['download_type'] ?? '') !== 'file')) {
            $errors['apk_file'][] = 'Debes subir un archivo APK para activar la descarga interna.';
        }

        if ($errors) {
            Session::flash('errors', $errors);
            $this->redirectWithMessage('/admin/apk', 'error', 'Debes completar la información de la APK.');
        }

        $id = (new ApkVersion())->saveCurrent($input, $request->file('apk_file'));
        (new ActivityLog())->record((int) user()['id'], 'apk_saved', 'apk_version', $id, 'Actualizó la versión actual del APK.', $request->ip());

        $this->redirectWithMessage('/admin/apk', 'success', 'Versión APK actualizada.');
    }

    public function reports(Request $request): string
    {
        return $this->render('admin/reports', [
            'title' => 'Reportes globales',
            'overview' => (new DashboardService())->adminOverview(),
            'certificates' => (new Certificate())->allIssued(),
        ]);
    }

    public function resources(Request $request): string
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'type' => trim((string) $request->query('type', '')),
            'status' => trim((string) $request->query('status', '')),
        ];

        $resourceModel = new AdminResource();

        return $this->render('admin/resources', [
            'title' => 'Biblioteca institucional',
            'resources' => $resourceModel->all($filters),
            'filters' => $filters,
            'counts' => $resourceModel->countsByType(),
        ]);
    }

    public function storeResource(Request $request): never
    {
        $input = $request->input();
        $errors = $this->validateResourcePayload($input, true, $request->file('resource_file'));

        if ($errors) {
            Session::flash('errors', $errors);
            $this->redirectWithMessage('/admin/recursos', 'error', 'Completa correctamente la información del recurso.');
        }

        $resourceId = (new AdminResource())->create($input, $request->file('resource_file'));
        (new ActivityLog())->record((int) user()['id'], 'admin_resource_created', 'admin_resource', $resourceId, 'Subió un recurso institucional.', $request->ip());

        $this->redirectWithMessage('/admin/recursos', 'success', 'Recurso institucional guardado.');
    }

    public function updateResource(Request $request, int $id): never
    {
        $input = $request->input();
        $errors = $this->validateResourcePayload($input, false, $request->file('resource_file'));
        $existing = (new AdminResource())->find($id);

        if (!$existing) {
            throw new \RuntimeException('Recurso institucional no encontrado.', 404);
        }

        if (($input['source_type'] ?? $existing['source_type']) === 'upload'
            && (($request->file('resource_file')['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK)
            && empty($existing['file_path'])) {
            $errors['resource_file'][] = 'Debes subir un archivo para conservar este recurso como carga interna.';
        }

        if ($errors) {
            Session::flash('errors', $errors);
            $this->redirectWithMessage('/admin/recursos', 'error', 'Revisa la información del recurso.');
        }

        (new AdminResource())->updateResource($id, $input, $request->file('resource_file'));
        (new ActivityLog())->record((int) user()['id'], 'admin_resource_updated', 'admin_resource', $id, 'Actualizó un recurso institucional.', $request->ip());

        $this->redirectWithMessage('/admin/recursos', 'success', 'Recurso actualizado.');
    }

    public function deleteResource(Request $request, int $id): never
    {
        (new AdminResource())->deleteResource($id);
        (new ActivityLog())->record((int) user()['id'], 'admin_resource_deleted', 'admin_resource', $id, 'Eliminó un recurso institucional.', $request->ip());

        $this->redirectWithMessage('/admin/recursos', 'success', 'Recurso eliminado.');
    }

    public function exportReport(Request $request, string $type): never
    {
        $export = (new ReportService())->export($type);
        Response::download($export['path'], $export['filename'], 'text/csv');
    }

    private function validateCoursePayload(array $input, bool $includeTeacher = false): array
    {
        $rules = [
            'category_id' => 'required|integer',
            'title' => 'required|min:5|max:180',
            'subtitle' => 'required|min:5|max:220',
            'description' => 'required|min:30',
            'estimated_duration' => 'required|min:3|max:80',
        ];

        if ($includeTeacher) {
            $rules['teacher_id'] = 'required|integer';
        }

        return Validator::validate($input, $rules);
    }

    private function validateResourcePayload(array $input, bool $creating, ?array $file): array
    {
        $errors = Validator::validate($input, [
            'title' => 'required|min:3|max:180',
            'resource_type' => 'required',
            'source_type' => 'required',
        ]);

        if (($input['source_type'] ?? 'upload') === 'link') {
            $errors = array_merge_recursive($errors, Validator::validate($input, ['external_url' => 'required|url']));
        }

        if (($input['source_type'] ?? 'upload') === 'upload' && $creating && (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK)) {
            $errors['resource_file'][] = 'Debes subir un archivo válido para este recurso.';
        }

        return $errors;
    }

    private function courseTeacherId(int $courseId): int
    {
        $course = (new Course())->findById($courseId);

        if (!$course) {
            throw new \RuntimeException('Curso no encontrado.', 404);
        }

        return (int) $course['teacher_id'];
    }

    private function uploadErrorMessage(\Throwable $exception, string $fallback): string
    {
        return $exception instanceof \RuntimeException ? $exception->getMessage() : $fallback;
    }

    private function userSummary(array $users): array
    {
        $summary = [
            'total' => count($users),
            'active' => 0,
            'inactive' => 0,
            'students' => 0,
            'teachers' => 0,
            'admins' => 0,
        ];

        foreach ($users as $userItem) {
            $summary[$userItem['status'] === 'active' ? 'active' : 'inactive']++;

            $key = match ($userItem['role_slug']) {
                'student' => 'students',
                'teacher' => 'teachers',
                default => 'admins',
            };

            $summary[$key]++;
        }

        return $summary;
    }
}
