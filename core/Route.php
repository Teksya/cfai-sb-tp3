<?php

declare(strict_types=1);

namespace Core;

final class Route
{
    private array $middleware = [];
    private ?string $name = null;

    public function __construct(public readonly string $method, public readonly string $uri, public readonly array $action)
    {
    }

    public function middleware(string ...$middleware): self
    {
        $this->middleware = [...$this->middleware, ...$middleware];

        return $this;
    }

    public function middlewareList(): array
    {
        return $this->middleware;
    }

    public function name(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function routeName(): ?string
    {
        return $this->name;
    }

    // Paramètres {id} de l'URL si la route correspond, null sinon.
    public function match(string $method, string $path): ?array
    {
        $regex = '#^' . preg_replace('#\{\w+\}#', '([^/]+)', $this->uri) . '$#';

        if ($method !== $this->method || preg_match($regex, $path, $matches) !== 1) {
            return null;
        }

        return array_slice($matches, 1);
    }
}
