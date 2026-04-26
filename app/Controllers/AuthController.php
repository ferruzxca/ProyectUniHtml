<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Models\ActivityLog;
use App\Models\PasswordReset;
use App\Models\User;
use App\Services\MailService;

final class AuthController extends Controller
{
    public function loginForm(Request $request): string
    {
        return $this->render('auth/login', ['title' => 'Iniciar sesión'], 'auth');
    }

    public function login(Request $request): never
    {
        $input = $request->input();
        $errors = Validator::validate($input, [
            'email' => 'required|email',
            'password' => 'required|min:8',
        ]);

        if ($errors) {
            Session::keepInput($input);
            Session::flash('errors', $errors);
            $this->redirectWithMessage('/login', 'error', 'Revisa los datos de acceso e inténtalo de nuevo.');
        }

        $userModel = new User();
        $user = $userModel->findByEmail((string) $input['email']);

        if (!$user || !password_verify((string) $input['password'], (string) $user['password_hash'])) {
            Session::keepInput($input);
            $this->redirectWithMessage('/login', 'error', 'Credenciales inválidas.');
        }

        if ($user['status'] !== 'active') {
            $this->redirectWithMessage('/login', 'error', 'Tu cuenta está desactivada. Contacta al administrador.');
        }

        Auth::instance()->login($user);
        $userModel->updateLastLogin((int) $user['id']);
        (new ActivityLog())->record((int) $user['id'], 'login', 'user', (int) $user['id'], 'Inicio de sesión exitoso.', $request->ip());

        Response::redirect('/dashboard');
    }

    public function registerForm(Request $request): string
    {
        return $this->render('auth/register', ['title' => 'Crear cuenta'], 'auth');
    }

    public function register(Request $request): never
    {
        $input = $request->input();
        $errors = Validator::validate($input, [
            'first_name' => 'required|min:2|max:100',
            'last_name' => 'required|min:2|max:100',
            'email' => 'required|email',
            'password' => 'required|min:8',
            'password_confirmation' => 'required|same:password',
        ]);

        $userModel = new User();
        if ($userModel->findByEmail((string) ($input['email'] ?? ''))) {
            $errors['email'][] = 'Ese correo ya está registrado.';
        }

        if ($errors) {
            Session::keepInput($input);
            Session::flash('errors', $errors);
            $this->redirectWithMessage('/registro', 'error', 'No fue posible completar el registro.');
        }

        $userId = $userModel->createUser($input, 'student');
        $user = $userModel->findById($userId);

        Auth::instance()->login($user);
        (new ActivityLog())->record($userId, 'register', 'user', $userId, 'Nuevo estudiante registrado.', $request->ip());

        $this->redirectWithMessage('/dashboard', 'success', 'Tu cuenta fue creada correctamente.');
    }

    public function forgotForm(Request $request): string
    {
        return $this->render('auth/forgot', ['title' => 'Recuperar contraseña'], 'auth');
    }

    public function sendReset(Request $request): never
    {
        $input = $request->input();
        $errors = Validator::validate($input, ['email' => 'required|email']);

        if ($errors) {
            Session::keepInput($input);
            Session::flash('errors', $errors);
            $this->redirectWithMessage('/recuperar', 'error', 'Debes escribir un correo válido.');
        }

        $user = (new User())->findByEmail((string) $input['email']);

        if ($user) {
            $token = (new PasswordReset())->create((int) $user['id'], (string) $user['email']);
            $resetUrl = url('resetear/' . $token);
            $sent = (new MailService())->sendResetLink((string) $user['email'], $resetUrl);

            (new ActivityLog())->record((int) $user['id'], 'password_reset_requested', 'user', (int) $user['id'], 'Solicitó restablecimiento de contraseña.', $request->ip());

            if (!$sent && config('app.debug', false)) {
                Session::flash('debug_reset_url', $resetUrl);
            }
        }

        $this->redirectWithMessage('/recuperar', 'success', 'Si el correo existe, recibirás un enlace de recuperación.');
    }

    public function resetForm(Request $request, string $token): string
    {
        $reset = (new PasswordReset())->findValid($token);

        if (!$reset) {
            throw new \RuntimeException('El enlace de recuperación no es válido o ya expiró.', 404);
        }

        return $this->render('auth/reset', [
            'title' => 'Restablecer contraseña',
            'token' => $token,
        ], 'auth');
    }

    public function resetPassword(Request $request, string $token): never
    {
        $resetModel = new PasswordReset();
        $reset = $resetModel->findValid($token);

        if (!$reset) {
            $this->redirectWithMessage('/recuperar', 'error', 'El enlace de recuperación ya no es válido.');
        }

        $input = $request->input();
        $errors = Validator::validate($input, [
            'password' => 'required|min:8',
            'password_confirmation' => 'required|same:password',
        ]);

        if ($errors) {
            Session::flash('errors', $errors);
            $this->redirectWithMessage('/resetear/' . $token, 'error', 'Debes capturar una contraseña válida.');
        }

        $userModel = new User();
        $userModel->updatePassword((int) $reset['user_id'], (string) $input['password']);
        $resetModel->markUsed((int) $reset['id']);
        (new ActivityLog())->record((int) $reset['user_id'], 'password_reset_completed', 'user', (int) $reset['user_id'], 'Restableció su contraseña.', $request->ip());

        $this->redirectWithMessage('/login', 'success', 'La contraseña fue actualizada correctamente.');
    }

    public function logout(Request $request): never
    {
        $currentUser = user();

        if ($currentUser) {
            (new ActivityLog())->record((int) $currentUser['id'], 'logout', 'user', (int) $currentUser['id'], 'Cerró sesión.', $request->ip());
        }

        Auth::instance()->logout();
        $this->redirectWithMessage('/', 'success', 'La sesión fue cerrada correctamente.');
    }
}

