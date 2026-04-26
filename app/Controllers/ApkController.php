<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\ApkVersion;

final class ApkController extends Controller
{
    public function publicDownload(Request $request): string
    {
        $apkModel = new ApkVersion();
        $isAndroidChrome = $this->isAndroidChromeRequest();

        return $this->render('apk/public', [
            'title' => 'Descarga la app Android',
            'apk' => $apkModel->currentForPublic(),
            'history' => $apkModel->history(),
            'isAndroidChrome' => $isAndroidChrome,
        ]);
    }

    public function download(Request $request): never
    {
        if (!$this->isAndroidChromeRequest()) {
            throw new \RuntimeException('La descarga de la APK solo está habilitada desde Chrome en Android.', 403);
        }

        $apk = (new ApkVersion())->resolveCurrentDownload();

        if (!$apk) {
            throw new \RuntimeException('No hay un APK disponible para descarga en este momento.', 404);
        }

        if ($apk['download_type'] === 'file') {
            $filename = 'UniVNube-v' . preg_replace('/[^a-zA-Z0-9._-]+/', '-', (string) $apk['version']) . '.apk';
            Response::download(public_path((string) $apk['file_path']), $filename, 'application/vnd.android.package-archive');
        }

        Response::redirect((string) $apk['external_url']);
    }

    private function isAndroidChromeRequest(): bool
    {
        $userAgent = strtolower((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));

        return str_contains($userAgent, 'android')
            && str_contains($userAgent, 'chrome/')
            && !str_contains($userAgent, ' wv')
            && !str_contains($userAgent, 'samsungbrowser/')
            && !str_contains($userAgent, 'edga/')
            && !str_contains($userAgent, 'opr/');
    }
}
