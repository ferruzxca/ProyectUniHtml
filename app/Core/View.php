<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $template, array $data = [], string $layout = 'main'): string
    {
        $templateFile = base_path('app/Views/' . $template . '.php');

        if (!is_file($templateFile)) {
            throw new \RuntimeException('Vista no encontrada: ' . $template, 500);
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $templateFile;
        $content = (string) ob_get_clean();

        if ($layout === '') {
            return $content;
        }

        $layoutFile = base_path('app/Views/layouts/' . $layout . '.php');

        if (!is_file($layoutFile)) {
            throw new \RuntimeException('Layout no encontrado: ' . $layout, 500);
        }

        ob_start();
        require $layoutFile;

        return (string) ob_get_clean();
    }
}

