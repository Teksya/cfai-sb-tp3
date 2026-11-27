<?php

declare(strict_types=1);

namespace Core;

use RuntimeException;

// Porte une réponse prête à l'envoi : json() et redirect() s'en servent pour interrompre un contrôleur (retour anticipé).
final class HttpResponseException extends RuntimeException
{
    public function __construct(public readonly Response $response)
    {
        parent::__construct('Réponse HTTP anticipée.');
    }
}
