<?php

declare(strict_types=1);

use App\Core\Config;
use App\Services\CertificateService;
use App\Support\Env;

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/bootstrap/autoload.php';

Env::load(BASE_PATH . '/.env');
Config::load(BASE_PATH . '/config');

$service = new CertificateService();

$practiceCertificates = [
    [
        'relative_path' => 'storage/certificates/certificado_demo.pdf',
        'folio' => 'UNV-20260422-SEED01',
        'student_name' => 'Diego Ramirez',
        'course_title' => 'Fundamentos de Computo en la Nube',
        'teacher_name' => 'Laura Mendoza',
        'issued_date' => '22/04/2026',
    ],
    [
        'relative_path' => 'storage/certificates/certificado_practica_01.pdf',
        'folio' => 'UNV-20260422-PRAC01',
        'student_name' => 'Andrea Lopez',
        'course_title' => 'Distribucion de APK en Plataformas Web',
        'teacher_name' => 'Mariana Soto',
        'issued_date' => '22/04/2026',
    ],
    [
        'relative_path' => 'storage/certificates/certificado_practica_02.pdf',
        'folio' => 'UNV-20260422-PRAC02',
        'student_name' => 'Laura Mendoza',
        'course_title' => 'PHP y MySQL para Plataformas Educativas',
        'teacher_name' => 'Raul Ferruzca',
        'issued_date' => '22/04/2026',
    ],
];

foreach ($practiceCertificates as $certificate) {
    $service->renderPracticeCertificate(
        $certificate['relative_path'],
        $certificate['folio'],
        $certificate['student_name'],
        $certificate['course_title'],
        $certificate['teacher_name'],
        $certificate['issued_date']
    );

    echo $certificate['relative_path'] . PHP_EOL;
}
