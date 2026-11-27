<?php

declare(strict_types=1);

namespace App\Models;

use App\Facades\DB;

final class User
{
    // Argon2id résiste mieux que bcrypt au cassage par carte graphique ; les anciens hachages sont convertis à la connexion.
    public const PASSWORD_ALGORITHM = PASSWORD_ARGON2ID;

    public static function find(int $id): ?array
    {
        $statement = DB::connection()->prepare('SELECT * FROM users WHERE id = ?');
        $statement->execute([$id]);

        return $statement->fetch() ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $statement = DB::connection()->prepare('SELECT * FROM users WHERE email = ?');
        $statement->execute([$email]);

        return $statement->fetch() ?: null;
    }

    public static function all(): array
    {
        return DB::connection()->query(
            'SELECT id, name, email, role, email_verified_at, created_at FROM users ORDER BY created_at DESC, id DESC'
        )->fetchAll();
    }

    public static function create(string $name, string $email, string $passwordHash): int
    {
        $pdo = DB::connection();
        $statement = $pdo->prepare('INSERT INTO users (name, email, password_hash, created_at) VALUES (?, ?, ?, ?)');
        $statement->execute([$name, $email, $passwordHash, date('Y-m-d H:i:s')]);

        return (int) $pdo->lastInsertId();
    }

    public static function markVerified(int $id): void
    {
        DB::connection()
            ->prepare('UPDATE users SET email_verified_at = COALESCE(email_verified_at, ?) WHERE id = ?')
            ->execute([date('Y-m-d H:i:s'), $id]);
    }

    public static function updateName(int $id, string $name): void
    {
        DB::connection()->prepare('UPDATE users SET name = ? WHERE id = ?')->execute([$name, $id]);
    }

    public static function updatePassword(int $id, string $passwordHash): void
    {
        DB::connection()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$passwordHash, $id]);
    }

    public static function setRole(int $id, string $role): void
    {
        DB::connection()->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $id]);
    }

    public static function delete(int $id): void
    {
        DB::connection()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    }

    public static function setTwoFactor(int $id, bool $enabled): void
    {
        DB::connection()->prepare('UPDATE users SET two_factor_enabled = ? WHERE id = ?')->execute([(int) $enabled, $id]);
    }
}
