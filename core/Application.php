<?php

declare(strict_types=1);

namespace Core;

final class Application extends Container
{
    private static ?self $instance = null;
    private array $providers = [];

    public function __construct(private readonly string $basePath)
    {
        self::$instance = $this;
        $this->instance(self::class, $this);
        $this->instance(Container::class, $this);
    }

    public static function getInstance(): self
    {
        return self::$instance;
    }

    public function basePath(string $path = ''): string
    {
        return $path === '' ? $this->basePath : $this->basePath . '/' . ltrim($path, '/');
    }

    // Un provider déclare ses services dans register(), puis les configure dans boot() une fois tous les providers enregistrés.
    public function register(string $provider): void
    {
        $instance = new $provider($this);
        $instance->register();
        $this->providers[] = $instance;
    }

    public function boot(): void
    {
        foreach ($this->providers as $provider) {
            $provider->boot();
        }
    }

    public function run(): void
    {
        $request = Request::capture();
        $this->instance(Request::class, $request);
        $this->make('kernel')->handle($request)->send();
    }
}
