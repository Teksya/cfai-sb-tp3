<?php

declare(strict_types=1);

namespace Core;

use Closure;
use ReflectionClass;
use ReflectionNamedType;
use RuntimeException;

// Conteneur de services : fabrique les objets, garde les singletons et injecte les dépendances déclarées dans les constructeurs.
class Container
{
    private array $bindings = [];
    private array $instances = [];

    public function singleton(string $id, ?Closure $factory = null): void
    {
        $this->bindings[$id] = ['factory' => $factory, 'shared' => true];
    }

    public function instance(string $id, mixed $value): void
    {
        $this->instances[$id] = $value;
    }

    public function has(string $id): bool
    {
        return array_key_exists($id, $this->instances) || isset($this->bindings[$id]);
    }

    public function make(string $id): mixed
    {
        if (array_key_exists($id, $this->instances)) {
            return $this->instances[$id];
        }

        $binding = $this->bindings[$id] ?? ['factory' => null, 'shared' => false];
        $object = $binding['factory'] === null ? $this->build($id) : ($binding['factory'])($this);

        if ($binding['shared']) {
            $this->instances[$id] = $object;
        }

        return $object;
    }

    // Résolution par réflexion : chaque paramètre typé par une classe est lui-même fabriqué par le conteneur.
    private function build(string $class): object
    {
        if (!class_exists($class)) {
            throw new RuntimeException("Service inconnu : {$class}");
        }

        $reflection = new ReflectionClass($class);
        $constructor = $reflection->getConstructor();

        if ($constructor === null) {
            return new $class();
        }

        $arguments = [];

        foreach ($constructor->getParameters() as $parameter) {
            $type = $parameter->getType();

            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $arguments[] = $this->make($type->getName());
            } elseif ($parameter->isDefaultValueAvailable()) {
                $arguments[] = $parameter->getDefaultValue();
            } else {
                throw new RuntimeException("Impossible de résoudre \${$parameter->getName()} pour {$class}.");
            }
        }

        return $reflection->newInstanceArgs($arguments);
    }
}
