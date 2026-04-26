<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Support\Env;

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/bootstrap/autoload.php';

Env::load(BASE_PATH . '/.env');
Config::load(BASE_PATH . '/config');

date_default_timezone_set(config('app.timezone', 'UTC'));

set_exception_handler(static function (Throwable $exception): void {
    $code = $exception->getCode();
    $status = is_int($code) && $code >= 400 && $code < 600 ? $code : 500;

    if (config('app.debug', false)) {
        http_response_code($status);
        echo '<pre>' . e((string) $exception) . '</pre>';
        return;
    }

    http_response_code($status);
    echo View::render(match ($status) {
        403 => 'errors/403',
        404 => 'errors/404',
        default => 'errors/500',
    }, ['exception' => $exception], 'main');
});

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }

    throw new ErrorException($message, 0, $severity, $file, $line);
});

Session::start([
    'name' => config('app.session.name', 'app_session'),
    'secure' => (bool) config('app.session.secure', true),
    'lifetime' => (int) config('app.session.lifetime', 120),
]);

Request::capture();

return require BASE_PATH . '/routes/web.php';

