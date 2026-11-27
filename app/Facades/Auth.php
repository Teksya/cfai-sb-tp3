<?php

declare(strict_types=1);

namespace App\Facades;

use Core\Facade;

// Utilisateur connecté (session) : accès statique au service App\Services\Auth.
final class Auth extends Facade
{
    protected static function accessor(): string
    {
        return \App\Services\Auth::class;
    }
}
