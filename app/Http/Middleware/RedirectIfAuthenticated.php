<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Facades\Auth;
use Closure;
use Core\Request;
use Core\Response;

// Alias « guest » : un utilisateur déjà connecté n'a rien à faire sur la connexion ou l'inscription.
final class RedirectIfAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            redirect('/profile');
        }

        return $next($request);
    }
}
