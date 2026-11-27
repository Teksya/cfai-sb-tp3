<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Middleware\Authenticate;
use App\Http\Middleware\CheckForMaintenance;
use App\Http\Middleware\HandleExceptions;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\RequireAdmin;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\StartSession;
use App\Http\Middleware\VerifyCsrfToken;
use Core\Request;
use Core\Response;
use Core\Router;

final class Kernel
{
    // Traversés par toutes les requêtes, dans cet ordre, avant le routeur.
    private const MIDDLEWARE = [
        SecurityHeaders::class,
        HandleExceptions::class,
        StartSession::class,
        VerifyCsrfToken::class,
        CheckForMaintenance::class,
    ];

    // Middleware ajoutés route par route dans routes/web.php.
    public const ROUTE_MIDDLEWARE = [
        'auth' => Authenticate::class,
        'admin' => RequireAdmin::class,
        'guest' => RedirectIfAuthenticated::class,
    ];

    public function __construct(private readonly Router $router)
    {
    }

    public function handle(Request $request): Response
    {
        return $this->router->pipeline(self::MIDDLEWARE, $request, fn (Request $request) => $this->router->dispatch($request));
    }
}
