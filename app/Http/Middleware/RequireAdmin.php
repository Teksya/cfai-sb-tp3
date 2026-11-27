<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Facades\Auth;
use Closure;
use Core\Request;
use Core\Response;

// Alias « admin » : le panel. Placé après « auth », qui renvoie déjà les visiteurs vers la connexion.
final class RequireAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::isAdmin()) {
            return $next($request);
        }

        if ($request->isApi()) {
            json(['error' => 'Accès réservé aux administrateurs.'], 403);
        }

        return view('errors.403', ['title' => 'Accès refusé'], 403);
    }
}
