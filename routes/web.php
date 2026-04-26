<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\ApkController;
use App\Controllers\AuthController;
use App\Controllers\CertificateController;
use App\Controllers\CourseController;
use App\Controllers\DashboardController;
use App\Controllers\ExamController;
use App\Controllers\HomeController;
use App\Controllers\ProfileController;
use App\Controllers\TeacherCourseController;
use App\Core\Router;

$router = new Router();

$router->get('/', [HomeController::class, 'index']);
$router->get('/catalogo', [CourseController::class, 'catalog']);
$router->get('/cursos/{slug}', [CourseController::class, 'show']);
$router->post('/cursos/{slug}/inscribirse', [CourseController::class, 'enroll'], ['auth', 'role:student', 'csrf']);
$router->get('/cursos/{slug}/aprender', [CourseController::class, 'learn'], ['auth', 'role:student']);
$router->post('/cursos/{slug}/progreso', [CourseController::class, 'updateProgress'], ['auth', 'role:student', 'csrf']);

$router->get('/apk', [ApkController::class, 'publicDownload']);
$router->get('/apk/descargar', [ApkController::class, 'download']);

$router->get('/login', [AuthController::class, 'loginForm'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest', 'csrf']);
$router->get('/registro', [AuthController::class, 'registerForm'], ['guest']);
$router->post('/registro', [AuthController::class, 'register'], ['guest', 'csrf']);
$router->get('/recuperar', [AuthController::class, 'forgotForm'], ['guest']);
$router->post('/recuperar', [AuthController::class, 'sendReset'], ['guest', 'csrf']);
$router->get('/resetear/{token}', [AuthController::class, 'resetForm'], ['guest']);
$router->post('/resetear/{token}', [AuthController::class, 'resetPassword'], ['guest', 'csrf']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth', 'csrf']);

$router->get('/dashboard', [DashboardController::class, 'index'], ['auth']);
$router->get('/perfil', [ProfileController::class, 'edit'], ['auth']);
$router->post('/perfil', [ProfileController::class, 'update'], ['auth', 'csrf']);

$router->get('/mis-cursos', [CourseController::class, 'myCourses'], ['auth', 'role:student']);
$router->get('/mis-certificados', [CertificateController::class, 'index'], ['auth', 'role:student']);
$router->get('/certificados/{folio}/descargar', [CertificateController::class, 'download'], ['auth']);

$router->get('/cursos/{slug}/examen', [ExamController::class, 'show'], ['auth', 'role:student']);
$router->post('/cursos/{slug}/examen', [ExamController::class, 'submit'], ['auth', 'role:student', 'csrf']);

$router->get('/profesor/cursos', [TeacherCourseController::class, 'index'], ['auth', 'role:teacher']);
$router->get('/profesor/cursos/nuevo', [TeacherCourseController::class, 'create'], ['auth', 'role:teacher']);
$router->post('/profesor/cursos', [TeacherCourseController::class, 'store'], ['auth', 'role:teacher', 'csrf']);
$router->get('/profesor/cursos/{id}/editar', [TeacherCourseController::class, 'edit'], ['auth', 'role:teacher']);
$router->post('/profesor/cursos/{id}/actualizar', [TeacherCourseController::class, 'update'], ['auth', 'role:teacher', 'csrf']);
$router->post('/profesor/cursos/{id}/videos-principales', [TeacherCourseController::class, 'saveMainVideos'], ['auth', 'role:teacher', 'csrf']);
$router->post('/profesor/cursos/{id}/videos-extra', [TeacherCourseController::class, 'storeSupplementalVideo'], ['auth', 'role:teacher', 'csrf']);
$router->post('/profesor/cursos/{id}/videos-extra/{videoId}/actualizar', [TeacherCourseController::class, 'updateSupplementalVideo'], ['auth', 'role:teacher', 'csrf']);
$router->post('/profesor/cursos/{id}/videos-extra/{videoId}/eliminar', [TeacherCourseController::class, 'deleteSupplementalVideo'], ['auth', 'role:teacher', 'csrf']);
$router->post('/profesor/cursos/{id}/videos-extra/reordenar', [TeacherCourseController::class, 'reorderSupplementalVideos'], ['auth', 'role:teacher', 'csrf']);
$router->post('/profesor/cursos/{id}/materiales', [TeacherCourseController::class, 'storeMaterial'], ['auth', 'role:teacher', 'csrf']);
$router->post('/profesor/cursos/{id}/materiales/{materialId}/eliminar', [TeacherCourseController::class, 'deleteMaterial'], ['auth', 'role:teacher', 'csrf']);
$router->post('/profesor/cursos/{id}/examen', [TeacherCourseController::class, 'saveExam'], ['auth', 'role:teacher', 'csrf']);
$router->post('/profesor/cursos/{id}/estado', [TeacherCourseController::class, 'changeStatus'], ['auth', 'role:teacher', 'csrf']);

$router->get('/admin', [AdminController::class, 'dashboard'], ['auth', 'role:admin']);
$router->get('/admin/usuarios', [AdminController::class, 'users'], ['auth', 'role:admin']);
$router->post('/admin/usuarios/{id}/estado', [AdminController::class, 'toggleUserStatus'], ['auth', 'role:admin', 'csrf']);
$router->post('/admin/usuarios/{id}/rol', [AdminController::class, 'changeUserRole'], ['auth', 'role:admin', 'csrf']);
$router->get('/admin/cursos', [AdminController::class, 'courses'], ['auth', 'role:admin']);
$router->post('/admin/cursos', [AdminController::class, 'storeCourse'], ['auth', 'role:admin', 'csrf']);
$router->get('/admin/cursos/{id}/editar', [AdminController::class, 'editCourse'], ['auth', 'role:admin']);
$router->post('/admin/cursos/{id}/actualizar', [AdminController::class, 'updateCourse'], ['auth', 'role:admin', 'csrf']);
$router->post('/admin/cursos/{id}/eliminar', [AdminController::class, 'deleteCourse'], ['auth', 'role:admin', 'csrf']);
$router->post('/admin/cursos/{id}/videos-principales', [AdminController::class, 'saveMainVideos'], ['auth', 'role:admin', 'csrf']);
$router->post('/admin/cursos/{id}/videos-extra', [AdminController::class, 'storeSupplementalVideo'], ['auth', 'role:admin', 'csrf']);
$router->post('/admin/cursos/{id}/videos-extra/{videoId}/actualizar', [AdminController::class, 'updateSupplementalVideo'], ['auth', 'role:admin', 'csrf']);
$router->post('/admin/cursos/{id}/videos-extra/{videoId}/eliminar', [AdminController::class, 'deleteSupplementalVideo'], ['auth', 'role:admin', 'csrf']);
$router->post('/admin/cursos/{id}/videos-extra/reordenar', [AdminController::class, 'reorderSupplementalVideos'], ['auth', 'role:admin', 'csrf']);
$router->post('/admin/cursos/{id}/materiales', [AdminController::class, 'storeMaterial'], ['auth', 'role:admin', 'csrf']);
$router->post('/admin/cursos/{id}/materiales/{materialId}/eliminar', [AdminController::class, 'deleteMaterial'], ['auth', 'role:admin', 'csrf']);
$router->post('/admin/cursos/{id}/examen', [AdminController::class, 'saveExam'], ['auth', 'role:admin', 'csrf']);
$router->post('/admin/cursos/{id}/estado', [AdminController::class, 'changeCourseStatus'], ['auth', 'role:admin', 'csrf']);
$router->get('/admin/categorias', [AdminController::class, 'categories'], ['auth', 'role:admin']);
$router->post('/admin/categorias', [AdminController::class, 'storeCategory'], ['auth', 'role:admin', 'csrf']);
$router->post('/admin/categorias/{id}/actualizar', [AdminController::class, 'updateCategory'], ['auth', 'role:admin', 'csrf']);
$router->post('/admin/categorias/{id}/eliminar', [AdminController::class, 'deleteCategory'], ['auth', 'role:admin', 'csrf']);
$router->get('/admin/recursos', [AdminController::class, 'resources'], ['auth', 'role:admin']);
$router->post('/admin/recursos', [AdminController::class, 'storeResource'], ['auth', 'role:admin', 'csrf']);
$router->post('/admin/recursos/{id}/actualizar', [AdminController::class, 'updateResource'], ['auth', 'role:admin', 'csrf']);
$router->post('/admin/recursos/{id}/eliminar', [AdminController::class, 'deleteResource'], ['auth', 'role:admin', 'csrf']);
$router->get('/admin/apk', [AdminController::class, 'apk'], ['auth', 'role:admin']);
$router->post('/admin/apk', [AdminController::class, 'saveApk'], ['auth', 'role:admin', 'csrf']);
$router->get('/admin/reportes', [AdminController::class, 'reports'], ['auth', 'role:admin']);
$router->get('/admin/reportes/exportar/{type}', [AdminController::class, 'exportReport'], ['auth', 'role:admin']);

return $router;
