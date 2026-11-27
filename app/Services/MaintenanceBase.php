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

    // Nombre de fichiers que la purge supprimerait (affiché sur le bouton).
    public function tmpFileCount(): int
    {
        $folder = config('maintenance.tmp_path');

        if (!is_dir($folder)) {
            return 0;
        }

        $count = 0;

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)) as $entry) {
            $count += $entry->getFilename() === '.gitkeep' ? 0 : 1;
        }

        return $count;
    }

    // État du serveur : versions, extensions, limites, dossiers accessibles en écriture, espace disque.
    // Chaque ligne : [libellé, valeur, true (vert) | false (rouge) | null (simple information)].
    public function system(): array
    {
        $writable = fn (string $path) => is_dir($path) && is_writable($path);
        $storage = app()->basePath('storage');
        $images = app()->basePath('public/assets/img/articles');

        return [
            'PHP' => [
                ['Version', PHP_VERSION, version_compare(PHP_VERSION, '8.3', '>=')],
                ['Interface', PHP_SAPI, null],
                ['Système', PHP_OS_FAMILY, null],
                ['Fuseau horaire', date_default_timezone_get() . ' · ' . date('d/m/Y H:i:s'), date_default_timezone_get() === 'Europe/Paris'],
                ['Mémoire maximale', ini_get('memory_limit'), null],
                ['Envoi de fichier maximal', ini_get('upload_max_filesize') . ' (formulaire : ' . ini_get('post_max_size') . ')', null],
            ],
            'Extensions' => array_map(
                fn (string $extension) => [$extension, extension_loaded($extension) ? 'chargée' : 'absente', extension_loaded($extension)],
                ['pdo_sqlite', 'fileinfo', 'openssl', 'mbstring', 'curl']
            ),
            'Base de données' => [
                ['SQLite', (string) DB::connection()->query('SELECT sqlite_version()')->fetchColumn(), null],
                ['Heure de SQLite (localtime)', (string) DB::connection()->query("SELECT datetime('now', 'localtime')")->fetchColumn(), null],
                ['Clés étrangères', DB::connection()->query('PRAGMA foreign_keys')->fetchColumn() ? 'activées' : 'désactivées', (bool) DB::connection()->query('PRAGMA foreign_keys')->fetchColumn()],
                ['Taille', humanSize($this->state()['size']), null],
            ],
            'Dossiers (écriture)' => [
                ['storage/database', $writable("{$storage}/database") ? 'accessible' : 'refusée', $writable("{$storage}/database")],
                ['storage/logs', $writable("{$storage}/logs") ? 'accessible' : 'refusée', $writable("{$storage}/logs")],
                ['storage/tmp', $writable("{$storage}/tmp") ? 'accessible' : 'refusée', $writable("{$storage}/tmp")],
                ['storage/backups', $writable("{$storage}/backups") ? 'accessible' : 'refusée', $writable("{$storage}/backups")],
                ['public/assets/img/articles', $writable($images) ? 'accessible' : 'refusée', $writable($images)],
                ['Espace disque libre', humanSize((int) disk_free_space($storage)), disk_free_space($storage) > 100 * 1024 * 1024],
            ],
        ];
    }

    // Dernières lignes du journal du site (storage/logs), du plus récent au plus ancien.
    public function logTail(int $lines): array
    {
        $files = glob(app()->basePath('storage/logs/' . (config('app.env') === 'test' ? 'test' : 'app') . '-*.log')) ?: [];
        rsort($files);

        if ($files === []) {
            return ['file' => null, 'lines' => []];
        }

        $content = file($files[0], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

        return ['file' => basename($files[0]), 'lines' => array_reverse(array_slice($content, -$lines))];
    }

    // Copie cohérente de la base (VACUUM INTO) dans storage/backups, hors du dossier purgé ; renvoie le nom du fichier.
    public function createBackup(): string
    {
        $folder = $this->backupFolder();

        if (!is_dir($folder)) {
            mkdir($folder, 0775, true);
        }

        $name = 'sauvegarde-' . date('Ymd-His') . '.sqlite';
        DB::connection()->prepare('VACUUM INTO ?')->execute(["{$folder}/{$name}"]);

        return $name;
    }

    public function backups(): array
    {
        $backups = [];

        foreach (glob($this->backupFolder() . '/sauvegarde-*.sqlite') ?: [] as $file) {
            $backups[] = ['id' => basename($file, '.sqlite'), 'name' => basename($file), 'size' => (int) filesize($file), 'date' => filemtime($file)];
        }

        usort($backups, fn (array $a, array $b) => $b['date'] <=> $a['date']);

        return $backups;
    }

    // Chemin d'une sauvegarde à partir de son identifiant (nom sans .sqlite, utilisé dans les URL) ;
    // null si l'identifiant n'a pas la forme attendue (pas de « ../ » possible) ou si le fichier n'existe pas.
    public function backupPath(string $id): ?string
    {
        $path = $this->backupFolder() . "/{$id}.sqlite";

        return preg_match('/^sauvegarde-\d{8}-\d{6}$/', $id) === 1 && is_file($path) ? $path : null;
    }

    private function backupFolder(): string
    {
        return config('maintenance.backup_path');
    }
}
