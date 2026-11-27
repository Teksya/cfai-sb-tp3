<?php

declare(strict_types=1);

namespace App\Models;

use App\Facades\DB;

final class Article
{
    // Tris proposés sur le site : la clé vient de l'URL, seule la valeur (écrite ici) entre dans le SQL.
    public const SORTS = [
        'recent' => 'a.date_creation DESC, a.id DESC',
        'prix-croissant' => 'a.prix ASC, a.id ASC',
        'prix-decroissant' => 'a.prix DESC, a.id DESC',
    ];

    // Modèles 3D disponibles (public/assets/js/wood.js), avec leur libellé ; même liste que la contrainte CHECK de la base.
    public const MODELS = [
        'table' => 'Table',
        'chaise' => 'Chaise',
        'tabouret' => 'Tabouret',
        'buffet' => 'Buffet',
        'etagere' => 'Étagère',
        'lampe' => 'Lampe',
        'suspension' => 'Suspension',
        'coupe' => 'Coupe',
        'planche' => 'Planche',
    ];

    // Le nom de la catégorie vient de la table categories, par jointure.
    private const QUERY = 'SELECT a.*, c.nom AS categorie_nom FROM articles a JOIN categories c ON c.id = a.categorie_id';

    // Site vitrine : articles disponibles uniquement. Panel : tous les articles ($onlyAvailable = false).
    public static function search(?int $categoryId, string $query, string $sort, bool $onlyAvailable = true): array
    {
        $conditions = $onlyAvailable ? ['a.disponible = 1'] : ['1 = 1'];
        $parameters = [];

        if ($categoryId !== null) {
            $conditions[] = 'a.categorie_id = ?';
            $parameters[] = $categoryId;
        }

        if ($query !== '') {
            // % et _ saisis par le visiteur sont cherchés tels quels, pas comme jokers de LIKE.
            $conditions[] = "a.nom LIKE ? ESCAPE '\\'";
            $parameters[] = '%' . addcslashes($query, '%_\\') . '%';
        }

        $statement = DB::connection()->prepare(
            self::QUERY . ' WHERE ' . implode(' AND ', $conditions) . ' ORDER BY ' . (self::SORTS[$sort] ?? self::SORTS['recent'])
        );
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public static function latest(int $count): array
    {
        $statement = DB::connection()->prepare(self::QUERY . ' WHERE a.disponible = 1 ORDER BY ' . self::SORTS['recent'] . ' LIMIT ?');
        $statement->execute([$count]);

        return $statement->fetchAll();
    }

    // Fiche publique : un article indisponible est introuvable, comme s'il n'existait pas.
    public static function findAvailable(int $id): ?array
    {
        $statement = DB::connection()->prepare(self::QUERY . ' WHERE a.id = ? AND a.disponible = 1');
        $statement->execute([$id]);

        return $statement->fetch() ?: null;
    }

    // Panel : un article quel que soit son état.
    public static function find(int $id): ?array
    {
        $statement = DB::connection()->prepare(self::QUERY . ' WHERE a.id = ?');
        $statement->execute([$id]);

        return $statement->fetch() ?: null;
    }

    // $data : nom, categorie_id, description, prix, disponible, image, model (déjà validés par le contrôleur).
    public static function create(array $data): int
    {
        $pdo = DB::connection();
        $pdo->prepare(
            'INSERT INTO articles (nom, categorie_id, description, prix, disponible, image, model, date_creation) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$data['nom'], $data['categorie_id'], $data['description'], $data['prix'], $data['disponible'], $data['image'], $data['model'], date('Y-m-d H:i:s')]);

        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        DB::connection()->prepare(
            'UPDATE articles SET nom = ?, categorie_id = ?, description = ?, prix = ?, disponible = ?, image = ?, model = ? WHERE id = ?'
        )->execute([$data['nom'], $data['categorie_id'], $data['description'], $data['prix'], $data['disponible'], $data['image'], $data['model'], $id]);
    }

    public static function toggleAvailability(int $id): void
    {
        DB::connection()->prepare('UPDATE articles SET disponible = 1 - disponible WHERE id = ?')->execute([$id]);
    }

    public static function delete(int $id): void
    {
        DB::connection()->prepare('DELETE FROM articles WHERE id = ?')->execute([$id]);
    }

    public static function countAvailable(): int
    {
        return (int) DB::connection()->query('SELECT COUNT(*) FROM articles WHERE disponible = 1')->fetchColumn();
    }
}
