<?php

declare(strict_types=1);

namespace App\Models;

use App\Facades\DB;

final class LoginAttempt
{
    public static function record(string $email, string $ipAddress): void
    {
        DB::connection()
            ->prepare('INSERT INTO login_attempts (email_hash, ip_address, created_at) VALUES (?, ?, ?)')
            ->execute([hash('sha256', $email), $ipAddress, date('Y-m-d H:i:s')]);
    }

    public static function clear(string $email): void
    {
        DB::connection()->prepare('DELETE FROM login_attempts WHERE email_hash = ?')->execute([hash('sha256', $email)]);
    }

    // Journal du module Maintenance : derniers échecs (l'adresse n'existe qu'en empreinte, jamais en clair).
    public static function latest(int $count): array
    {
        $statement = DB::connection()->prepare('SELECT * FROM login_attempts ORDER BY id DESC LIMIT ?');
        $statement->execute([$count]);

        return $statement->fetchAll();
    }

    public static function countSince(int $seconds): int
    {
        $statement = DB::connection()->prepare('SELECT COUNT(*) FROM login_attempts WHERE created_at > ?');
        $statement->execute([date('Y-m-d H:i:s', time() - $seconds)]);

        return (int) $statement->fetchColumn();
    }

    // Secondes à attendre avant une nouvelle tentative (0 si elle est permise).
    public static function secondsToWait(string $email, string $ipAddress): int
    {
        $rate = config('rate.login');

        return max(
            self::wait('email_hash', hash('sha256', $email), $rate['account_limit'], $rate),
            self::wait('ip_address', $ipAddress, $rate['ip_limit'], $rate),
        );
    }

    // $column vient du code (email_hash ou ip_address), jamais d'une saisie.
    private static function wait(string $column, string $value, int $limit, array $rate): int
    {
        $statement = DB::connection()->prepare(
            "SELECT COUNT(*) AS failures, MAX(created_at) AS last_failure FROM login_attempts WHERE {$column} = ? AND created_at > ?"
        );
        $statement->execute([$value, date('Y-m-d H:i:s', time() - $rate['window_seconds'])]);
        $attempts = $statement->fetch();

        if ($attempts['failures'] < $limit) {
            return 0;
        }

        // Délai progressif : 1 minute au seuil, puis doublé à chaque nouvel échec, plafonné à 1 heure.
        $delay = min($rate['max_delay_seconds'], $rate['first_delay_seconds'] * 2 ** ($attempts['failures'] - $limit));

        return max(0, $delay - (time() - strtotime($attempts['last_failure'])));
    }
}
