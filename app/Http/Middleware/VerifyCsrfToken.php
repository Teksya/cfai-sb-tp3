<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Core\Request;
use Core\Response;

final class VerifyCsrfToken
{
    // Toute écriture doit présenter le jeton CSRF de la session : en-tête X-CSRF-Token (JavaScript) ou champ caché csrf.
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->method() === 'POST') {
            $token = $request->header('X-CSRF-Token') ?? $request->input()['csrf'] ?? '';

            if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
                json(['error' => 'Votre session a expiré. Rechargez la page puis réessayez.'], 403);
            }
        }

        return $next($request);
    }
}
