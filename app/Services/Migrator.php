<?php

declare(strict_types=1);

namespace App\Services;

use App\Facades\DB;
use PDO;
use RuntimeException;

final class Migrator
{
    // Applique, dans l'ordre des fichiers, les migrations pas encore passées ; renvoie leurs noms.
    public static function migrate(): array
    {
        $pdo = self::connection();
        $applied = $pdo->query('SELECT name FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
        $names = [];

        foreach (glob(self::folder() . '/*.sql') as $file) {
            $name = basename($file, '.sql');

            if (in_array($name, $applied, true)) {
                continue;
            }

            self::run(self::section($file, 'up'));
            $pdo->prepare('INSERT INTO migrations (name, applied_at) VALUES (?, ?)')->execute([$name, date('Y-m-d H:i:s')]);
            $names[] = $name;
        }

        return $names;
    }

    // Annule la dernière migration appliquée ; renvoie son nom, ou null s'il n'y en a plus.
    public static function rollback(): ?string
    {
        $pdo = self::connection();
        $name = $pdo->query('SELECT name FROM migrations ORDER BY name DESC LIMIT 1')->fetchColumn();

        if ($name === false) {
            return null;
        }

        self::run(self::section(self::folder() . "/{$name}.sql", 'down'));
        $pdo->prepare('DELETE FROM migrations WHERE name = ?')->execute([$name]);

        return $name;
    }

    public static function seed(): void
    {
        self::run(file_get_contents(app()->basePath('database/seed.sql')));
    }

    // Noms des tables de l'application (sans les tables internes de SQLite).
    public static function tables(): array
    {
        return DB::connection()
            ->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    // Supprime toutes les tables : réservé au poste de développement et aux tests.
    public static function dropAll(): void
    {
        $pdo = DB::connection();
        $pdo->exec('PRAGMA foreign_keys = OFF');

        // Les noms viennent de SQLite lui-même (sqlite_master), pas d'une saisie.
        foreach (self::tables() as $table) {
            $pdo->exec("DROP TABLE \"{$table}\"");
        }

        $pdo->exec('PRAGMA foreign_keys = ON');
    }

    private static function folder(): string
    {
        return app()->basePath('database/migrations');
    }

    private static function connection(): PDO
    {
        $pdo = DB::connection();
        $pdo->exec('CREATE TABLE IF NOT EXISTS migrations (name TEXT PRIMARY KEY, applied_at TEXT NOT NULL)');

        return $pdo;
    }

    private static function section(string $file, string $direction): string
    {
        $sections = explode('-- migrate:down', file_get_contents($file));

        if (count($sections) !== 2) {
            throw new RuntimeException(basename($file) . ' doit contenir une seule ligne « -- migrate:down ».');
        }

        return $direction === 'up' ? $sections[0] : $sections[1];
    }

    private static function run(string $sql): void
    {
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);

        foreach (array_filter(array_map('trim', preg_split('/;\s*$/m', $sql))) as $statement) {
            DB::connection()->exec($statement);
        }
    }
}
