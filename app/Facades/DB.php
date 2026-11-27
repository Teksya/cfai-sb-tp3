<?php

declare(strict_types=1);

namespace App\Facades;

use App\Services\Database;
use Core\Facade;

// Connexion à la base SQLite : accès statique au service Database.
final class DB extends Facade
{
    protected static function accessor(): string
    {
        return Database::class;
    }
}
