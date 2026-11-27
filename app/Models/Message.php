<?php

declare(strict_types=1);

namespace App\Models;

use App\Facades\DB;

final class Message
{
    public static function create(string $nom, string $email, string $message): int
    {
        $pdo = DB::connection();
        $pdo->prepare('INSERT INTO messages (nom, email, message, date_envoi) VALUES (?, ?, ?, ?)')
            ->execute([$nom, $email, $message, date('Y-m-d H:i:s')]);

        return (int) $pdo->lastInsertId();
    }
}
