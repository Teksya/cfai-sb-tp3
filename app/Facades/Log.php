<?php

declare(strict_types=1);

namespace App\Facades;

use App\Services\Logger;
use Core\Facade;

// Journal dans storage/logs : accès statique au service Logger.
final class Log extends Facade
{
    protected static function accessor(): string
    {
        return Logger::class;
    }
}
