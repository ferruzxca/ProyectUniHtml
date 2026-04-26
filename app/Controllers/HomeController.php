<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Models\ApkVersion;
use App\Models\Category;
use App\Models\Course;

final class HomeController extends Controller
{
    public function index(Request $request): string
    {
        $courseModel = new Course();
        $categories = (new Category())->all();
        $featuredCourses = $courseModel->featured(6);
        $apk = (new ApkVersion())->current();

        return $this->render('public/home', [
            'title' => 'Plataforma educativa premium compatible con Hostinger',
            'categories' => $categories,
            'featuredCourses' => $featuredCourses,
            'apk' => $apk,
        ]);
    }
}

