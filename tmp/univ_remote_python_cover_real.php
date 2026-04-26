<?php
declare(strict_types=1);
define('BASE_PATH', '/home/u186891664/domains/univ.ferruzca.pro/public_html');
require BASE_PATH . '/bootstrap/autoload.php';
App\Support\Env::load(BASE_PATH . '/.env');
App\Core\Config::load(BASE_PATH . '/config');

copy('/home/u186891664/python-cover-real.jpg', '/home/u186891664/python-cover-real-upload.jpg');
$data = [
    'teacher_id' => 2,
    'category_id' => 5,
    'title' => 'Python para principiantes',
    'subtitle' => 'Inicio en Python',
    'description' => 'Inicio de python, conocer los primeros pasos con sintaxis clara, ejercicios guiados y practica real para comenzar a construir logica de programacion.',
    'objectives_text' => 'Que el alumno entienda que es Python, como imprimir texto, guardar datos en variables, pedir informacion al usuario, usar condicionales, usar ciclos y crear una funcion sencilla.',
    'status' => 'draft',
    'estimated_duration' => '6 horas',
    'difficulty' => 'Basico',
    'featured' => 1,
    'sequential_lock' => 1,
    'attempts_allowed' => 1,
];
$file = [
    'error' => UPLOAD_ERR_OK,
    'tmp_name' => '/home/u186891664/python-cover-real-upload.jpg',
    'size' => filesize('/home/u186891664/python-cover-real-upload.jpg'),
    'name' => 'python-cover-real.jpg',
];
$courseModel = new App\Models\Course();
$courseModel->updateCourse(4, 2, $data, $file);
$course = $courseModel->findById(4);
echo $course['cover_path'] . PHP_EOL;
