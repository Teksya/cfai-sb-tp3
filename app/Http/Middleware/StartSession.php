<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Core\Request;
use Core\Response;

final class StartSession
{
    public function handle(Request $request, Closure $next): Response
    {
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'httponly' => true,
            // Secure dès que le site est servi en HTTPS ; le WAMP local reste en HTTP.
            'secure' => $request->isSecure(),
            // Lax et non Strict : avec Strict, un lien reçu par e-mail (« Voir mes locations ») arriverait déconnecté.
            'samesite' => 'Lax',
        ]);
        session_start();

        return $next($request);
    }
}
