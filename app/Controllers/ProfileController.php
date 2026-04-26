<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\ActivityLog;
use App\Models\User;

final class ProfileController extends Controller
{
    public function edit(Request $request): string
    {
        return $this->render('profile/edit', [
            'title' => 'Mi perfil',
            'profile' => (new User())->findById((int) user()['id']),
        ]);
    }

    public function update(Request $request): never
    {
        $input = $request->input();
        $errors = Validator::validate($input, [
            'first_name' => 'required|min:2|max:100',
            'last_name' => 'required|min:2|max:100',
            'email' => 'required|email',
        ]);

        $userModel = new User();
        $currentUser = user();
        $existing = $userModel->findByEmail((string) ($input['email'] ?? ''));

        if ($existing && (int) $existing['id'] !== (int) $currentUser['id']) {
            $errors['email'][] = 'Ese correo ya pertenece a otro usuario.';
        }

        if ($errors) {
            Session::keepInput($input);
            Session::flash('errors', $errors);
            $this->redirectWithMessage('/perfil', 'error', 'No fue posible actualizar el perfil.');
        }

        $userModel->updateProfile((int) $currentUser['id'], $input, $request->file('avatar'));
        (new ActivityLog())->record((int) $currentUser['id'], 'profile_updated', 'user', (int) $currentUser['id'], 'Actualizó su perfil.', $request->ip());

        $this->redirectWithMessage('/perfil', 'success', 'Tu perfil fue actualizado.');
    }
}

