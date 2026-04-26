<?php

declare(strict_types=1);

namespace App\Core;

final class Middleware
{
    public static function handle(Request $request, array $middlewares): void
    {
        foreach ($middlewares as $middleware) {
            if ($middleware === 'guest' && Auth::instance()->check()) {
                Response::redirect('/dashboard');
            }

            if ($middleware === 'auth' && !Auth::instance()->check()) {
                Session::flash('alert', [
                    'type' => 'error',
                    'message' => 'Debes iniciar sesión para continuar.',
                ]);

                Response::redirect('/login');
            }

            if (str_starts_with($middleware, 'role:')) {
                $roles = array_map('trim', explode(',', substr($middleware, 5)));

                if (!Auth::instance()->hasRole(...$roles)) {
                    throw new \RuntimeException('Acceso no autorizado', 403);
                }
            }

            if ($middleware === 'csrf' && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                if (!Csrf::validate((string) $request->input('_token'))) {
                    throw new \RuntimeException('Token CSRF inválido', 403);
                }
            }
        }
    }
}

