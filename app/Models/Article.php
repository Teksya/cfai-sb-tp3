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

    // Le nom de la catégorie vient de la table categories, par jointure.
    private const QUERY = 'SELECT a.*, c.nom AS categorie_nom FROM articles a JOIN categories c ON c.id = a.categorie_id';

    // Articles visibles sur le site : disponibles uniquement, filtrés et triés par la base.
    public static function search(?int $categoryId, string $query, string $sort): array
    {
        $conditions = ['a.disponible = 1'];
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
}
