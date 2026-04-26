<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\Certificate;

final class CertificateController extends Controller
{
    public function index(Request $request): string
    {
        return $this->render('student/certificates', [
            'title' => 'Mis certificados',
            'certificates' => (new Certificate())->studentCertificates((int) user()['id']),
        ]);
    }

    public function download(Request $request, string $folio): never
    {
        $certificate = (new Certificate())->findByFolio($folio);

        if (!$certificate) {
            throw new \RuntimeException('Certificado no encontrado.', 404);
        }

        $currentUser = user();
        $allowed = has_role('admin')
            || (int) $certificate['student_id'] === (int) $currentUser['id']
            || (int) $certificate['teacher_id'] === (int) $currentUser['id'];

        if (!$allowed) {
            throw new \RuntimeException('No puedes descargar ese certificado.', 403);
        }

        Response::download(
            public_path($certificate['file_path']),
            'certificado_' . strtolower($certificate['folio']) . '.pdf',
            'application/pdf'
        );
    }
}

