<?php

declare(strict_types=1);

namespace App\Models;

use App\Facades\DB;

final class Category
{
    public static function all(): array
    {
        return DB::connection()->query('SELECT id, nom FROM categories ORDER BY nom')->fetchAll();
    }

    // Avec le nombre d'articles de chaque catégorie (LEFT JOIN : les catégories vides comptent 0).
    public static function allWithCounts(): array
    {
        return DB::connection()->query(
            'SELECT c.id, c.nom, COUNT(a.id) AS articles FROM categories c LEFT JOIN articles a ON a.categorie_id = c.id GROUP BY c.id ORDER BY c.nom'
        )->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = DB::connection()->prepare('SELECT id, nom FROM categories WHERE id = ?');
        $statement->execute([$id]);

        return $statement->fetch() ?: null;
    }

    public static function findByName(string $nom): ?array
    {
        $statement = DB::connection()->prepare('SELECT id, nom FROM categories WHERE nom = ?');
        $statement->execute([$nom]);

        return $statement->fetch() ?: null;
    }

    public static function create(string $nom): int
    {
        $pdo = DB::connection();
        $pdo->prepare('INSERT INTO categories (nom) VALUES (?)')->execute([$nom]);

        return (int) $pdo->lastInsertId();
    }

    public static function rename(int $id, string $nom): void
    {
        DB::connection()->prepare('UPDATE categories SET nom = ? WHERE id = ?')->execute([$nom, $id]);
    }

    public static function articleCount(int $id): int
    {
        $statement = DB::connection()->prepare('SELECT COUNT(*) FROM articles WHERE categorie_id = ?');
        $statement->execute([$id]);

        return (int) $statement->fetchColumn();
    }

    public static function delete(int $id): void
    {
        DB::connection()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
    }

    public static function count(): int
    {
        return (int) DB::connection()->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    }
}
