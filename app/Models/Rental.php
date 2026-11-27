<?php

declare(strict_types=1);

namespace App\Models;

use App\Facades\DB;
use DateTimeImmutable;
use Throwable;

final class Rental
{
    // La date du jour est passée par PHP (premier paramètre) pour ne dépendre que de son fuseau.
    private const QUERY = "SELECT r.*, s.name AS server_name, s.game, s.icon, s.cpu, s.ram_gb, s.storage_gb, s.datacenter, s.port, s.slots,
            CASE
                WHEN r.status = 'cancelled' THEN 'cancelled'
                WHEN r.end_date >= ? THEN 'active'
                ELSE 'expired'
            END AS state
        FROM rentals r
        JOIN servers s ON s.id = r.server_id";

    // Même jour N mois plus tard ; si ce jour n'existe pas (31 janvier + 1 mois), dernier jour du mois.
    public static function endDate(DateTimeImmutable $start, int $months): DateTimeImmutable
    {
        $end = $start->modify("first day of +{$months} months");

        return $end->setDate((int) $end->format('Y'), (int) $end->format('m'), min((int) $start->format('d'), (int) $end->format('t')));
    }

    // Renvoie null quand le serveur n'a plus d'exemplaire disponible.
    public static function create(int $serverId, int $userId, string $startDate, string $endDate, float $totalPrice): ?int
    {
        $pdo = DB::connection();

        // BEGIN IMMEDIATE réserve l'écriture dès le début : deux locations simultanées du dernier exemplaire passent l'une après l'autre.
        $pdo->exec('BEGIN IMMEDIATE');

        try {
            if (Server::find($serverId)['available'] < 1) {
                $pdo->exec('ROLLBACK');
                return null;
            }

            $pdo->prepare(
                'INSERT INTO rentals (server_id, user_id, start_date, end_date, total_price) VALUES (?, ?, ?, ?, ?)'
            )->execute([$serverId, $userId, $startDate, $endDate, $totalPrice]);
            $rentalId = (int) $pdo->lastInsertId();
            $pdo->exec('COMMIT');
        } catch (Throwable $exception) {
            $pdo->exec('ROLLBACK');
            throw $exception;
        }

        return $rentalId;
    }

    public static function forUser(int $userId): array
    {
        $statement = DB::connection()->prepare(self::QUERY . ' WHERE r.user_id = ? ORDER BY r.start_date DESC, r.id DESC');
        $statement->execute([date('Y-m-d'), $userId]);

        return $statement->fetchAll();
    }

    public static function find(int $id, int $userId): ?array
    {
        $statement = DB::connection()->prepare(self::QUERY . ' WHERE r.id = ? AND r.user_id = ?');
        $statement->execute([date('Y-m-d'), $id, $userId]);

        return $statement->fetch() ?: null;
    }

    public static function cancel(int $id): void
    {
        DB::connection()
            ->prepare("UPDATE rentals SET status = 'cancelled', cancelled_at = ? WHERE id = ?")
            ->execute([date('Y-m-d H:i:s'), $id]);
    }
}
