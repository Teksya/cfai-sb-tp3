<?php

declare(strict_types=1);

namespace App\Facades;

use App\Services\Mailer;
use Core\Facade;

// Envoi des e-mails (SMTP ou journal) : accès statique au service Mailer.
final class Mail extends Facade
{
    protected static function accessor(): string
    {
        return Mailer::class;
    }
}
