<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function render(string $view, array $data = [], string $layout = 'main'): string
    {
        return View::render($view, $data, $layout);
    }

    protected function redirectWithMessage(string $path, string $type, string $message): never
    {
        Session::flash('alert', [
            'type' => $type,
            'message' => $message,
        ]);

        Response::redirect($path);
    }
}

