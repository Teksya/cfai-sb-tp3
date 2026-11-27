<?php

declare(strict_types=1);

namespace App\Providers;

use App\Facades\Auth;
use App\Models\Setting;
use Core\Application;
use Core\View;

final class ViewServiceProvider
{
    public function __construct(private readonly Application $app)
    {
    }

    public function register(): void
    {
        $this->app->singleton(View::class, fn (Application $app) => new View(
            $app->basePath('resources/views'),
            $app->basePath('storage/tmp/views'),
        ));
    }

    // Le layout reçoit ses données d'ici : les vues n'appellent ni la session ni la base.
    public function boot(): void
    {
        $this->app->make(View::class)->composer('layouts.app', function (): array {
            $isAdmin = Auth::isAdmin();

            return [
                'currentUser' => Auth::user(),
                'isAdmin' => $isAdmin,
                'maintenanceActive' => $isAdmin && Setting::get('maintenance') === '1',
                'cspNonce' => $this->app->has('csp.nonce') ? $this->app->make('csp.nonce') : '',
                'basePath' => request()->basePath(),
            ];
        });
    }
}
