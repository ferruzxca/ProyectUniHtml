<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

final class FileStorage
{
    private const MIME_EXTENSION_MAP = [
        'image/jpeg' => ['jpg', 'jpeg', 'jfif'],
        'image/jpg' => ['jpg', 'jpeg'],
        'image/pjpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
        'video/mp4' => ['mp4'],
        'application/mp4' => ['mp4'],
        'video/webm' => ['webm'],
        'video/quicktime' => ['mov', 'qt'],
        'video/x-m4v' => ['m4v'],
        'application/pdf' => ['pdf'],
        'application/zip' => ['zip'],
        'application/x-zip-compressed' => ['zip'],
        'application/vnd.android.package-archive' => ['apk'],
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['docx'],
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => ['xlsx'],
        'application/vnd.ms-powerpoint' => ['ppt'],
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => ['pptx'],
    ];

    private const UPLOAD_ERROR_MESSAGES = [
        UPLOAD_ERR_INI_SIZE => 'El archivo excede el límite configurado por el servidor.',
        UPLOAD_ERR_FORM_SIZE => 'El archivo excede el límite permitido por el formulario.',
        UPLOAD_ERR_PARTIAL => 'La carga del archivo quedó incompleta. Inténtalo de nuevo.',
        UPLOAD_ERR_NO_FILE => 'No se recibió ningún archivo.',
        UPLOAD_ERR_NO_TMP_DIR => 'El servidor no tiene disponible una carpeta temporal de carga.',
        UPLOAD_ERR_CANT_WRITE => 'El servidor no pudo escribir el archivo en disco.',
        UPLOAD_ERR_EXTENSION => 'Una extensión del servidor bloqueó la carga del archivo.',
    ];

    public static function store(array $file, string $directory, array $allowedMimes, int $maxSizeMb): string
    {
        $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($errorCode !== UPLOAD_ERR_OK) {
            throw new RuntimeException(self::UPLOAD_ERROR_MESSAGES[$errorCode] ?? 'No fue posible subir el archivo.');
        }

        $tmpPath = $file['tmp_name'] ?? '';

        if (!is_uploaded_file($tmpPath) && !is_file($tmpPath)) {
            throw new RuntimeException('Archivo temporal inválido.');
        }

        $size = (int) ($file['size'] ?? 0);
        $maxBytes = $maxSizeMb * 1024 * 1024;

        if ($size <= 0) {
            throw new RuntimeException('El archivo llegó vacío o no pudo ser procesado por el servidor.');
        }

        if ($size > $maxBytes) {
            throw new RuntimeException('El archivo excede el tamaño permitido de ' . $maxSizeMb . ' MB.');
        }

        $allowedMimes = array_values(array_unique(array_map(static fn (string $mime): string => strtolower(trim($mime)), $allowedMimes)));
        $extension = strtolower((string) pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $detectedMimes = self::detectMimes($tmpPath);

        if (!self::isAllowedUpload($detectedMimes, $allowedMimes, $extension)) {
            $reportedType = $detectedMimes ? implode(', ', $detectedMimes) : 'desconocido';
            throw new RuntimeException('Tipo de archivo no permitido. El servidor reportó: ' . $reportedType . '.');
        }

        $safeName = date('YmdHis') . '_' . bin2hex(random_bytes(8)) . ($extension ? '.' . $extension : '');
        $targetDir = public_path($directory);

        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            throw new RuntimeException('No fue posible crear el directorio de destino.');
        }

        if (!is_writable($targetDir)) {
            throw new RuntimeException('El directorio de destino no tiene permisos de escritura.');
        }

        $targetPath = $targetDir . '/' . $safeName;

        if (!move_uploaded_file($tmpPath, $targetPath) && !rename($tmpPath, $targetPath)) {
            throw new RuntimeException('No fue posible mover el archivo subido.');
        }

        @chmod($targetPath, 0664);

        return trim($directory, '/') . '/' . $safeName;
    }

    public static function delete(?string $relativePath): void
    {
        if (!$relativePath) {
            return;
        }

        $absolutePath = public_path($relativePath);

        if (is_file($absolutePath)) {
            unlink($absolutePath);
        }
    }

    private static function detectMimes(string $path): array
    {
        $detected = [];

        if (class_exists(\finfo::class)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($path);

            if (is_string($mime) && $mime !== '') {
                $detected[] = strtolower($mime);
            }
        }

        if (function_exists('mime_content_type')) {
            $mime = mime_content_type($path);

            if (is_string($mime) && $mime !== '') {
                $detected[] = strtolower($mime);
            }
        }

        return array_values(array_unique(array_filter($detected)));
    }

    private static function isAllowedUpload(array $detectedMimes, array $allowedMimes, string $extension): bool
    {
        foreach ($detectedMimes as $mime) {
            if (in_array($mime, $allowedMimes, true)) {
                return true;
            }
        }

        if ($extension === '') {
            return false;
        }

        $allowedExtensions = [];

        foreach ($allowedMimes as $mime) {
            foreach (self::MIME_EXTENSION_MAP[$mime] ?? [] as $allowedExtension) {
                $allowedExtensions[] = $allowedExtension;
            }
        }

        return in_array($extension, array_values(array_unique($allowedExtensions)), true);
    }
}
