<?php

declare(strict_types=1);

use App\Http\Kernel;
use App\Providers\AppServiceProvider;
use App\Providers\RouteServiceProvider;
use App\Providers\ViewServiceProvider;
use Core\Application;

$basePath = dirname(__DIR__);

// Chargement automatique des classes : App\ dans app/, Core\ dans core/ (sans Composer).
spl_autoload_register(function (string $class) use ($basePath): void {
    foreach (['App\\' => 'app/', 'Core\\' => 'core/'] as $prefix => $folder) {
        if (!str_starts_with($class, $prefix)) {
            continue;
        }

        $file = $basePath . '/' . $folder . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

        if (is_file($file)) {
            require $file;
        }

        return;
    }
});

require $basePath . '/helpers.php';

$app = new Application($basePath);
$app->singleton('kernel', fn (Application $app) => $app->make(Kernel::class));
$app->register(AppServiceProvider::class);
$app->register(ViewServiceProvider::class);
$app->register(RouteServiceProvider::class);
$app->boot();

return $app;
