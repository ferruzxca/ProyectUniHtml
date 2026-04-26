<?php
declare(strict_types=1);
define('BASE_PATH', '/home/u186891664/domains/univ.ferruzca.pro/public_html');
require BASE_PATH . '/bootstrap/autoload.php';
App\Support\Env::load(BASE_PATH . '/.env');
App\Core\Config::load(BASE_PATH . '/config');

copy('/home/u186891664/V1.mp4', '/home/u186891664/V1-upload.mp4');
copy('/home/u186891664/test-cover.jpg', '/home/u186891664/test-cover-upload.jpg');

$payload = [
    'title_1' => 'Introduccion a Python',
    'duration_minutes_1' => 10,
    'short_description_1' => 'Primer acercamiento al curso de Python.',
    'source_type_1' => 'upload',
    'external_url_1' => '',
    'title_2' => 'Modulo 1',
    'duration_minutes_2' => 10,
    'source_type_2' => 'external',
    'external_url_2' => '',
    'title_3' => 'Modulo 2',
    'duration_minutes_3' => 10,
    'source_type_3' => 'external',
    'external_url_3' => '',
    'title_4' => 'Modulo 3',
    'duration_minutes_4' => 10,
    'source_type_4' => 'external',
    'external_url_4' => '',
    'title_5' => 'Modulo 4',
    'duration_minutes_5' => 10,
    'source_type_5' => 'external',
    'external_url_5' => '',
    'title_6' => 'Cierre',
    'duration_minutes_6' => 10,
    'source_type_6' => 'external',
    'external_url_6' => '',
];

$files = [
    'video_file_1' => [
        'error' => UPLOAD_ERR_OK,
        'tmp_name' => '/home/u186891664/V1-upload.mp4',
        'size' => filesize('/home/u186891664/V1-upload.mp4'),
        'name' => 'V1.mp4',
    ],
    'thumbnail_1' => [
        'error' => UPLOAD_ERR_OK,
        'tmp_name' => '/home/u186891664/test-cover-upload.jpg',
        'size' => filesize('/home/u186891664/test-cover-upload.jpg'),
        'name' => 'test-cover.jpg',
    ],
];

$courseModel = new App\Models\Course();
$courseModel->saveMainVideos(4, 2, $payload, $files);
$course = $courseModel->findById(4);
foreach ($course['main_videos'] as $video) {
    echo implode("\t", [
        $video['id'],
        $video['order_index'],
        $video['title'],
        $video['source_type'],
        $video['file_path'] ?? '',
        $video['thumbnail_path'] ?? '',
    ]) . PHP_EOL;
}
