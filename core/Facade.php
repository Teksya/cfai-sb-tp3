<?php

declare(strict_types=1);

namespace Core;

// Accès statique (Auth::user()) à un service rangé dans le conteneur : l'appel est relayé à l'instance partagée.
abstract class Facade
{
    abstract protected static function accessor(): string;

    public static function __callStatic(string $method, array $arguments): mixed
    {
        return Application::getInstance()->make(static::accessor())->$method(...$arguments);
    }
}
