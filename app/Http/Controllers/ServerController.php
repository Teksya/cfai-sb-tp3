<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Server;
use Core\Response;

final class ServerController
{
    public function index(): Response
    {
        json(['servers' => Server::all()]);
    }

    public function show(string $id): Response
    {
        $server = Server::find((int) $id);

        if ($server === null) {
            json(['error' => 'Serveur introuvable.'], 404);
        }

        json(['server' => $server]);
    }
}
