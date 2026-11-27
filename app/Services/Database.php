<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

final class Database
{
    private ?PDO $connection = null;

    public function connection(): PDO
    {
        if ($this->connection === null) {
            $path = config('database.path');

            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0775, true);
            }

            $this->connection = new PDO("sqlite:{$path}", null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => config('database.busy_timeout'),
            ]);

            // SQLite ne vérifie les clés étrangères (et ON DELETE CASCADE) que si on le lui demande, à chaque connexion.
            $this->connection->exec('PRAGMA foreign_keys = ON');
        }

        return $this->connection;
    }
}
