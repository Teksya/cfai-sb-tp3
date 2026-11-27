<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Controllers\PageController;
use App\Http\Kernel;
use Core\Application;
use Core\Router;

final class RouteServiceProvider
{
    public function __construct(private readonly Application $app)
    {
    }

    public function register(): void
    {
        $this->app->singleton(Router::class);
    }

    public function boot(): void
    {
        $router = $this->app->make(Router::class);

        foreach (Kernel::ROUTE_MIDDLEWARE as $alias => $class) {
            $router->aliasMiddleware($alias, $class);
        }

        require $this->app->basePath('routes/web.php');
        $router->fallback([PageController::class, 'notFound']);
    }
}
