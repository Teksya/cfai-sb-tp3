<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Auth;
use App\Services\Database;
use App\Services\Logger;
use App\Services\Mailer;
use Core\Application;

final class AppServiceProvider
{
    public function __construct(private readonly Application $app)
    {
    }

    // Une seule instance de chaque service par requête (une connexion à la base, un journal…).
    public function register(): void
    {
        $this->app->singleton(Database::class);
        $this->app->singleton(Logger::class);
        $this->app->singleton(Mailer::class);
        $this->app->singleton(Auth::class);
    }

    public function boot(): void
    {
        date_default_timezone_set(config('app.timezone'));
    }
}
