<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Services\DashboardService;

final class DashboardController extends Controller
{
    public function index(Request $request): string
    {
        $dashboard = new DashboardService();
        $currentUser = user();

        if (!$currentUser) {
            throw new \RuntimeException('Sesión inválida.', 403);
        }

        return match ($currentUser['role_slug']) {
            'student' => $this->render('student/dashboard', [
                'title' => 'Dashboard del estudiante',
                'overview' => $dashboard->studentOverview((int) $currentUser['id']),
            ]),
            'teacher' => $this->render('teacher/dashboard', [
                'title' => 'Dashboard del profesor',
                'overview' => $dashboard->teacherOverview((int) $currentUser['id']),
            ]),
            'admin' => $this->render('admin/dashboard', [
                'title' => 'Dashboard del super administrador',
                'overview' => $dashboard->adminOverview(),
            ]),
            default => $this->render('errors/403', ['title' => 'Acceso no autorizado']),
        };
    }
}

