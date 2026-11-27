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

        assertSame(6, (int) DB::connection()->query('SELECT COUNT(*) FROM servers')->fetchColumn());
    },

    'les clés étrangères sont vérifiées par SQLite' => function () {
        assertSame(1, (int) DB::connection()->query('PRAGMA foreign_keys')->fetchColumn());

        try {
            DB::connection()->exec("INSERT INTO rentals (server_id, user_id, start_date, end_date, total_price) VALUES (1, 999999, '2026-01-01', '2026-02-01', 9.9)");
            $error = null;
        } catch (PDOException $exception) {
            $error = $exception->getMessage();
        }

        assertTrue(str_contains((string) $error, 'FOREIGN KEY constraint failed'), 'Une location sans utilisateur existant doit être refusée.');
    },

    "la base SQLite est rangée dans storage/, hors du dossier public" => function () {
        $path = str_replace('\\', '/', config('database.path'));

        assertTrue(str_starts_with($path, str_replace('\\', '/', app()->basePath('storage/database/'))), 'La base doit être dans storage/database.');
        assertTrue(is_file($path), 'Le fichier de la base doit exister.');
    },
];
