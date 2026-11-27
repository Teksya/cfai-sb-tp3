<?php

declare(strict_types=1);

namespace Core;

use Closure;
use RuntimeException;

final class Router
{
    private array $routes = [];
    private array $groups = [];
    private array $aliases = [];
    private array $fallback = [];

    public function __construct(private readonly Container $container)
    {
    }

    public function get(string $uri, array $action): Route
    {
        return $this->add('GET', $uri, $action);
    }

    public function post(string $uri, array $action): Route
    {
        return $this->add('POST', $uri, $action);
    }

    // Groupe de routes : préfixe d'URL et middleware communs (ex. tout le panel derrière « admin »).
    public function group(array $attributes, Closure $routes): void
    {
        $this->groups[] = ['prefix' => $attributes['prefix'] ?? '', 'middleware' => (array) ($attributes['middleware'] ?? [])];
        $routes($this);
        array_pop($this->groups);
    }

    public function aliasMiddleware(string $alias, string $class): void
    {
        $this->aliases[$alias] = $class;
    }

    // Action appelée quand aucune route ne correspond (page introuvable).
    public function fallback(array $action): void
    {
        $this->fallback = $action;
    }

    public function url(string $name, array $parameters = []): string
    {
        foreach ($this->routes as $route) {
            if ($route->routeName() === $name) {
                return preg_replace_callback('#\{(\w+)\}#', fn (array $match) => (string) $parameters[$match[1]], $route->uri);
            }
        }

        throw new RuntimeException("Route inconnue : {$name}");
    }

    public function dispatch(Request $request): Response
    {
        foreach ($this->routes as $route) {
            $parameters = $route->match($request->method(), $request->path());

            if ($parameters === null) {
                continue;
            }

            $middleware = array_map(fn (string $alias) => $this->aliases[$alias] ?? $alias, $route->middlewareList());

            return $this->pipeline($middleware, $request, fn () => $this->call($route->action, $parameters));
        }

        return $this->call($this->fallback, []);
    }

    // Chaîne de responsabilité : chaque middleware reçoit la requête et décide d'appeler le suivant ou de répondre lui-même.
    public function pipeline(array $middleware, Request $request, Closure $destination): Response
    {
        $next = $destination;

        foreach (array_reverse($middleware) as $class) {
            $next = function (Request $request) use ($class, $next): Response {
                try {
                    return $this->container->make($class)->handle($request, $next);
                } catch (HttpResponseException $exception) {
                    return $exception->response;
                }
            };
        }

        return $next($request);
    }

    private function add(string $method, string $uri, array $action): Route
    {
        $prefix = implode('', array_column($this->groups, 'prefix'));
        $route = new Route($method, rtrim($prefix . $uri, '/') ?: '/', $action);
        $route->middleware(...array_merge([], ...array_column($this->groups, 'middleware')));
        $this->routes[] = $route;

        return $route;
    }

    private function call(array $action, array $parameters): Response
    {
        [$class, $method] = $action;

        try {
            return $this->container->make($class)->$method(...$parameters);
        } catch (HttpResponseException $exception) {
            return $exception->response;
        }
    }
}
