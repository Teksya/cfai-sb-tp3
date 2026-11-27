<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Facades\Auth;
use App\Models\AuditLog;
use App\Models\User;
use Core\Request;
use Core\Response;

// Routes protégées par le middleware « auth » : Auth::user() n'est jamais null ici.
final class ProfileController
{
    public function __construct(private readonly Request $request)
    {
    }

    public function edit(): Response
    {
        return view('profile.index', [
            'title' => 'Profil',
            'user' => User::find(Auth::id()),
        ]);
    }

    public function update(): Response
    {
        $userId = Auth::id();
        $name = trim((string) ($this->request->input()['name'] ?? ''));

        if ($name === '') {
            json(['error' => 'Le nom est obligatoire.'], 422);
        }

        User::updateName($userId, $name);
        Auth::login(User::find($userId));

        json(['message' => 'Profil mis à jour.']);
    }

    public function password(): Response
    {
        $user = User::find(Auth::id());
        $data = $this->request->input();
        $password = (string) ($data['password'] ?? '');

        if (!password_verify((string) ($data['current_password'] ?? ''), $user['password_hash'])) {
            json(['error' => 'Mot de passe actuel incorrect.'], 422);
        }

        if (strlen($password) < config('admin.password_min_length')) {
            json(['error' => 'Le nouveau mot de passe doit faire 8 caractères minimum.'], 422);
        }

        User::updatePassword($user['id'], password_hash($password, User::PASSWORD_ALGORITHM));
        AuditLog::record($user['id'], 'password_changed');

        json(['message' => 'Mot de passe modifié.']);
    }

    public function twoFactor(): Response
    {
        $user = User::find(Auth::id());
        $data = $this->request->input();

        if (!password_verify((string) ($data['password'] ?? ''), $user['password_hash'])) {
            json(['error' => 'Mot de passe incorrect.'], 422);
        }

        $enabled = (bool) ($data['enabled'] ?? false);
        User::setTwoFactor($user['id'], $enabled);
        AuditLog::record($user['id'], $enabled ? 'two_factor_enabled' : 'two_factor_disabled');

        json(['redirect' => '/profile']);
    }
}
