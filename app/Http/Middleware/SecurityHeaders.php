<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Core\Request;
use Core\Response;

final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Le nonce change à chaque requête : seul le script en ligne du layout, qui le porte, peut s'exécuter.
        $nonce = base64_encode(random_bytes(16));
        app()->instance('csp.nonce', $nonce);

        $response = $next($request)
            ->withHeader('Content-Security-Policy', "default-src 'self'; script-src 'self' 'nonce-{$nonce}'; "
                . "style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' data:; "
                . "connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'")
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('X-Frame-Options', 'DENY')
            ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->withHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        if ($request->isSecure()) {
            $response->withHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
