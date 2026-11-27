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

    // Les non lus d'abord, puis du plus récent au plus ancien.
    public static function all(): array
    {
        return DB::connection()->query('SELECT * FROM messages ORDER BY lu ASC, date_envoi DESC, id DESC')->fetchAll();
    }

    // Tableau de bord : les plus récents, non lus d'abord.
    public static function latest(int $count): array
    {
        $statement = DB::connection()->prepare('SELECT * FROM messages ORDER BY lu ASC, date_envoi DESC, id DESC LIMIT ?');
        $statement->execute([$count]);

        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = DB::connection()->prepare('SELECT * FROM messages WHERE id = ?');
        $statement->execute([$id]);

        return $statement->fetch() ?: null;
    }

    public static function markRead(int $id): void
    {
        DB::connection()->prepare('UPDATE messages SET lu = 1 WHERE id = ?')->execute([$id]);
    }

    public static function delete(int $id): void
    {
        DB::connection()->prepare('DELETE FROM messages WHERE id = ?')->execute([$id]);
    }

    public static function unreadCount(): int
    {
        return (int) DB::connection()->query('SELECT COUNT(*) FROM messages WHERE lu = 0')->fetchColumn();
    }
}
