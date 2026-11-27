<?php

declare(strict_types=1);

use App\Facades\DB;
use App\Services\Migrator;

return [
    'relancer les migrations ne réapplique rien' => function () {
        assertSame([], Migrator::migrate());
    },

    'toutes les migrations sont réversibles puis réapplicables' => function () {
        $before = Migrator::tables();

        while (Migrator::rollback() !== null) {
        }

        assertSame(['migrations'], Migrator::tables(), 'Après annulation complète, seule la table migrations doit rester.');

        Migrator::migrate();
        assertSame($before, Migrator::tables());
    },

    'le seed peut être relancé sans créer de doublon' => function () {
        Migrator::seed();

        assertSame(4, (int) DB::connection()->query('SELECT COUNT(*) FROM categories')->fetchColumn());
        assertSame(5, (int) DB::connection()->query('SELECT COUNT(*) FROM articles')->fetchColumn());
    },

    'les clés étrangères sont vérifiées par SQLite' => function () {
        assertSame(1, (int) DB::connection()->query('PRAGMA foreign_keys')->fetchColumn());

        try {
            DB::connection()->exec("INSERT INTO articles (categorie_id, nom, prix) VALUES (999999, 'Test', 10)");
            $error = null;
        } catch (PDOException $exception) {
            $error = $exception->getMessage();
        }

        assertTrue(str_contains((string) $error, 'FOREIGN KEY constraint failed'), 'Un article sans catégorie existante doit être refusé.');
    },

    "la base SQLite est rangée dans storage/, hors du dossier public" => function () {
        $path = str_replace('\\', '/', config('database.path'));

        assertTrue(str_starts_with($path, str_replace('\\', '/', app()->basePath('storage/database/'))), 'La base doit être dans storage/database.');
        assertTrue(is_file($path), 'Le fichier de la base doit exister.');
    },
];
