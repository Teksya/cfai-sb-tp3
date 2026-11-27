<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;

// Utilisateur connecté, gardé en session.
final class Auth
{
    public function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int) $user['id'], 'name' => $user['name'], 'email' => $user['email']];
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public function id(): ?int
    {
        return $this->user()['id'] ?? null;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    // Le rôle est relu en base et non en session : un compte rétrogradé perd l'accès tout de suite.
    public function isAdmin(): bool
    {
        return $this->check() && (User::find((int) $this->id())['role'] ?? null) === 'admin';
    }
}
