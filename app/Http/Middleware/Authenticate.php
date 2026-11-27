<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Facades\Auth;
use Closure;
use Core\Request;
use Core\Response;

// Alias « auth » : pages et API réservées aux utilisateurs connectés.
final class Authenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            return $next($request);
        }

        if ($request->isApi()) {
            json(['error' => 'Connexion requise.'], 401);
        }

        redirect('/login');
    }
}
