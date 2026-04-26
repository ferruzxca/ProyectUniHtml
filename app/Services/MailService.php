<?php

declare(strict_types=1);

namespace App\Services;

final class MailService
{
    public function sendResetLink(string $email, string $resetUrl): bool
    {
        if (!config('app.mail.enabled', false)) {
            return false;
        }

        $subject = 'Recuperación de acceso - ' . config('app.name');
        $message = '<html><body style="font-family:Arial,sans-serif;background:#050816;color:#f8fafc;padding:24px;">'
            . '<h2>Recuperación de contraseña</h2>'
            . '<p>Haz clic en el siguiente enlace para restablecer tu contraseña:</p>'
            . '<p><a href="' . e($resetUrl) . '" style="display:inline-block;padding:12px 18px;background:#7c3aed;color:#ffffff;border-radius:8px;text-decoration:none;">Restablecer contraseña</a></p>'
            . '<p>Si no solicitaste este cambio, puedes ignorar este correo.</p>'
            . '</body></html>';

        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . config('app.mail.from_name') . ' <' . config('app.mail.from') . '>',
        ];

        return mail($email, $subject, $message, implode("\r\n", $headers));
    }
}

