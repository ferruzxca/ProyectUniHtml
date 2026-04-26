<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\FileStorage;

final class ApkVersion extends BaseModel
{
    public function current(): ?array
    {
        return $this->fetchOne(
            'SELECT * FROM apk_versions WHERE is_current = 1 ORDER BY released_at DESC, id DESC LIMIT 1'
        );
    }

    public function currentForPublic(): ?array
    {
        $apk = $this->current();

        if (!$apk) {
            return null;
        }

        $apk['download_ready'] = $this->isDownloadReady($apk);
        $apk['download_url'] = $apk['download_ready'] ? path_url('apk/descargar') : null;
        $apk['download_issue'] = $apk['download_ready'] ? null : $this->downloadIssue($apk);

        return $apk;
    }

    public function history(): array
    {
        return $this->fetchAll(
            'SELECT * FROM apk_versions ORDER BY released_at DESC, id DESC LIMIT 12'
        );
    }

    public function saveCurrent(array $data, ?array $apkFile = null): int
    {
        $current = $this->current();
        $filePath = (($current['download_type'] ?? '') === 'file') ? ($current['file_path'] ?? null) : null;
        $fileSize = (($current['download_type'] ?? '') === 'file') ? (isset($current['file_size']) ? (int) $current['file_size'] : null) : null;
        $downloadType = trim((string) ($data['download_type'] ?? 'link'));
        $externalUrl = trim((string) ($data['external_url'] ?? ''));

        if ($downloadType === 'file' && $apkFile && ($apkFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $filePath = FileStorage::store(
                $apkFile,
                'storage/uploads/apk',
                [
                    'application/vnd.android.package-archive',
                    'application/octet-stream',
                    'application/zip',
                    'application/x-zip-compressed',
                ],
                512
            );
            $fileSize = filesize(public_path($filePath));
        }

        if ($downloadType === 'file' && !$filePath) {
            throw new \RuntimeException('Debes subir un archivo APK válido antes de publicarlo.');
        }

        if ($downloadType === 'link' && $externalUrl === '') {
            throw new \RuntimeException('Debes indicar un enlace válido para la APK.');
        }

        return $this->transaction(function () use ($data, $downloadType, $filePath, $fileSize): int {
            $this->execute('UPDATE apk_versions SET is_current = 0 WHERE is_current = 1');

            return $this->insert(
                'INSERT INTO apk_versions (
                    version, download_type, file_path, external_url, release_notes, file_size,
                    is_current, released_at, created_at, updated_at
                 ) VALUES (
                    :version, :download_type, :file_path, :external_url, :release_notes, :file_size,
                    1, :released_at, NOW(), NOW()
                 )',
                [
                    'version' => trim($data['version']),
                    'download_type' => $downloadType,
                    'file_path' => $downloadType === 'file' ? $filePath : null,
                    'external_url' => $downloadType === 'link' ? trim((string) ($data['external_url'] ?? '')) : null,
                    'release_notes' => trim((string) ($data['release_notes'] ?? '')),
                    'file_size' => $fileSize,
                    'released_at' => trim((string) ($data['released_at'] ?? date('Y-m-d'))),
                ]
            );
        });
    }

    public function resolveCurrentDownload(): ?array
    {
        $apk = $this->current();

        if (!$apk || !$this->isDownloadReady($apk)) {
            return null;
        }

        return $apk;
    }

    private function isDownloadReady(array $apk): bool
    {
        if (($apk['download_type'] ?? '') === 'file') {
            $path = trim((string) ($apk['file_path'] ?? ''));

            return $path !== '' && is_file(public_path($path));
        }

        $url = trim((string) ($apk['external_url'] ?? ''));

        if ($url === '') {
            return false;
        }

        return !$this->isBrokenInternalApkLink($url);
    }

    private function downloadIssue(array $apk): string
    {
        if (($apk['download_type'] ?? '') === 'file') {
            return 'No hay un archivo APK cargado en el servidor para esta versión.';
        }

        return 'El enlace de descarga actual no es válido o todavía no tiene un APK disponible.';
    }

    private function isBrokenInternalApkLink(string $url): bool
    {
        $parsed = parse_url($url);

        if ($parsed === false) {
            return true;
        }

        $path = (string) ($parsed['path'] ?? '');
        $host = (string) ($parsed['host'] ?? '');
        $appHost = (string) parse_url(config('app.url'), PHP_URL_HOST);

        if ($host !== '' && $host !== $appHost) {
            return false;
        }

        if ($path === '' || !str_ends_with(strtolower($path), '.apk')) {
            return false;
        }

        $normalized = ltrim($path, '/');

        return !is_file(base_path($normalized)) && !is_file(public_path($normalized));
    }
}
