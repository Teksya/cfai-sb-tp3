<?php

declare(strict_types=1);

namespace App\Services;

use App\Facades\DB;
use FilesystemIterator;
use PDO;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

// Maintenance de la base SQLite (état, contrôles, optimisation) et purge des fichiers temporaires.
final class MaintenanceBase
{
    // Taille du fichier, pages SQLite, et nombre de lignes de chaque table.
    public function state(): array
    {
        $pdo = DB::connection();
        $path = config('database.path');
        clearstatcache(true, $path);
        $tables = [];

        // Les noms viennent de SQLite lui-même (sqlite_master), pas d'une saisie.
        foreach ($pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) {
            $tables[$table] = (int) $pdo->query("SELECT COUNT(*) FROM \"{$table}\"")->fetchColumn();
        }

        return [
            'path' => $path,
            'size' => (int) filesize($path),
            'pageCount' => (int) $pdo->query('PRAGMA page_count')->fetchColumn(),
            'pageSize' => (int) $pdo->query('PRAGMA page_size')->fetchColumn(),
            'freePages' => (int) $pdo->query('PRAGMA freelist_count')->fetchColumn(),
            'tables' => $tables,
        ];
    }

    // Intégrité du fichier (renvoie « ok » si tout va bien) et lignes dont la clé étrangère pointe dans le vide.
    public function check(): array
    {
        $pdo = DB::connection();
        $integrity = $pdo->query('PRAGMA integrity_check')->fetchAll(PDO::FETCH_COLUMN);

        return [
            'integrity' => $integrity === ['ok'] ? [] : $integrity,
            'foreignKeys' => $pdo->query('PRAGMA foreign_key_check')->fetchAll(),
        ];
    }

    // VACUUM recopie la base sans les pages libérées (compactage), ANALYZE met à jour les statistiques de l'optimiseur.
    // Renvoie le nombre d'octets gagnés.
    public function optimize(): int
    {
        $before = $this->state()['size'];
        DB::connection()->exec('VACUUM');
        DB::connection()->exec('ANALYZE');

        return max(0, $before - $this->state()['size']);
    }

    // Vide storage/tmp (vues compilées…) ; renvoie le nombre de fichiers supprimés.
    // La base vit dans storage/database : par construction, elle n'est jamais dans le dossier purgé.
    public function purgeTmp(): int
    {
        $folder = realpath(config('maintenance.tmp_path'));
        $database = realpath(config('database.path'));

        if ($folder === false) {
            return 0;
        }

        if ($database !== false && str_starts_with($database, $folder . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('La base SQLite est dans le dossier temporaire : purge refusée.');
        }

        $deleted = 0;
        $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);

        foreach ($entries as $entry) {
            // .gitkeep garde le dossier dans le dépôt.
            if ($entry->getFilename() === '.gitkeep') {
                continue;
            }

            if ($entry->isDir()) {
                rmdir($entry->getPathname());
            } else {
                unlink($entry->getPathname());
                $deleted++;
            }
        }

        return $deleted;
    }
}
