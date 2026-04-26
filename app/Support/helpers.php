<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;

function env(string $key, mixed $default = null): mixed
{
    return $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key) ?: $default;
}

function base_path(string $path = ''): string
{
    return BASE_PATH . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

function public_path(string $path = ''): string
{
    return base_path('public' . ($path !== '' ? '/' . ltrim($path, '/') : ''));
}

function storage_path(string $path = ''): string
{
    return base_path('storage' . ($path !== '' ? '/' . ltrim($path, '/') : ''));
}

function config(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

function request(): Request
{
    return Request::instance();
}

function url(string $path = ''): string
{
    return config('app.url') . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

function path_url(string $path = ''): string
{
    return '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $normalizedPath = 'assets/' . ltrim($path, '/');
    $absolutePath = public_path($normalizedPath);
    $version = is_file($absolutePath) ? '?v=' . filemtime($absolutePath) : '';

    return path_url($normalizedPath) . $version;
}

function view(string $template, array $data = [], string $layout = 'main'): string
{
    return View::render($template, $data, $layout);
}

function redirect(string $path, int $status = 302): never
{
    Response::redirect($path, $status);
}

function back(): never
{
    Response::back();
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function old(string $key, mixed $default = ''): mixed
{
    return Session::old($key, $default);
}

function flash(string $key, mixed $default = null): mixed
{
    return Session::flashValue($key, $default);
}

function csrf_token(): string
{
    return Csrf::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function auth(): Auth
{
    return Auth::instance();
}

function user(): ?array
{
    return auth()->user();
}

function is_logged(): bool
{
    return auth()->check();
}

function has_role(string ...$roles): bool
{
    return auth()->hasRole(...$roles);
}

function is_active_route(string $path): bool
{
    return request()->path() === trim($path, '/') || request()->path() === trim($path, '/') . '/';
}

function format_date(?string $date, string $format = 'd/m/Y'): string
{
    if (!$date) {
        return 'Sin fecha';
    }

    return (new DateTimeImmutable($date))->format($format);
}

function format_datetime(?string $date): string
{
    return format_date($date, 'd/m/Y H:i');
}

function course_status_label(string $status): string
{
    return match ($status) {
        'published' => 'Publicado',
        'archived' => 'Archivado',
        default => 'Borrador',
    };
}

function enrollment_status_label(string $status): string
{
    return match ($status) {
        'in_progress' => 'En progreso',
        'passed' => 'Aprobado',
        'failed' => 'Reprobado',
        default => 'Inscrito',
    };
}

function file_url(?string $relativePath): ?string
{
    if (!$relativePath) {
        return null;
    }

    return path_url(ltrim($relativePath, '/'));
}

function format_bytes(?int $bytes): string
{
    $size = (int) ($bytes ?? 0);

    if ($size <= 0) {
        return '0 B';
    }

    $units = ['B', 'KB', 'MB', 'GB'];
    $power = min((int) floor(log($size, 1024)), count($units) - 1);
    $value = $size / (1024 ** $power);

    return number_format($value, $power === 0 ? 0 : 1) . ' ' . $units[$power];
}

function resource_type_label(string $type): string
{
    return match ($type) {
        'guide' => 'Guía',
        'exam_template' => 'Plantilla de examen',
        'certificate_template' => 'Plantilla de certificado',
        'new_course_pack' => 'Kit para curso nuevo',
        default => 'Recurso',
    };
}

function resource_status_label(int|string $status): string
{
    return (int) $status === 1 ? 'Activo' : 'Inactivo';
}

function course_cover_url(array $course): string
{
    if (!empty($course['cover_path'])) {
        return (string) file_url($course['cover_path']);
    }

    $variants = [
        asset('images/course-wave-a.svg'),
        asset('images/course-wave-b.svg'),
        asset('images/course-wave-c.svg'),
    ];

    $seed = (string) ($course['slug'] ?? $course['category_slug'] ?? $course['title'] ?? 'curso');
    $hash = (int) sprintf('%u', crc32($seed));

    return $variants[$hash % count($variants)];
}

function slugify(string $value): string
{
    $normalized = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;
    $normalized = strtolower(trim($normalized));
    $normalized = preg_replace('/[^a-z0-9]+/', '-', $normalized) ?: '';

    return trim($normalized, '-') ?: 'item';
}
