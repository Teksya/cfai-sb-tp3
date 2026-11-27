<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Facades\Auth;
use App\Models\AuditLog;
use App\Models\LoginAttempt;
use App\Models\Setting;
use App\Services\MaintenanceBase;
use Core\Request;
use Core\Response;
use PDOException;

// Module « Maintenance » du panel : mode maintenance, système, journaux, sauvegardes, purge de storage/tmp.
final class MaintenanceController
{
    public function __construct(private readonly Request $request, private readonly MaintenanceBase $maintenance)
    {
    }

    public function index(): Response
    {
        return view('admin.maintenance.index', [
            'title' => 'Maintenance',
            'enabled' => Setting::get('maintenance') === '1',
            'message' => Setting::get('maintenance_message') ?? '',
            'tmpFiles' => $this->maintenance->tmpFileCount(),
            'databaseSize' => $this->maintenance->state()['size'],
            'backupCount' => count($this->maintenance->backups()),
            'failedLogins' => LoginAttempt::countSince(3600),
        ]);
    }

    public function system(): Response
    {
        return view('admin.maintenance.system', [
            'title' => 'Maintenance · Système',
            'sections' => $this->maintenance->system(),
        ]);
    }

    public function logs(): Response
    {
        return view('admin.maintenance.logs', [
            'title' => 'Maintenance · Journaux',
            'events' => AuditLog::latest(50),
            'labels' => AuditLog::LABELS,
            'failures' => LoginAttempt::latest(20),
            'failuresLastHour' => LoginAttempt::countSince(3600),
            'siteLog' => $this->maintenance->logTail(80),
        ]);
    }

    public function backups(): Response
    {
        return view('admin.maintenance.backup', [
            'title' => 'Maintenance · Sauvegarde',
            'backups' => $this->maintenance->backups(),
        ]);
    }

    public function update(): Response
    {
        $data = $this->request->input();
        $enabled = (string) ($data['enabled'] ?? '0') === '1';
        $message = trim((string) ($data['message'] ?? ''));

        if (mb_strlen($message) > 255) {
            json(['error' => 'Le message doit faire 255 caractères maximum.'], 422);
        }

        Setting::set('maintenance', $enabled ? '1' : '0');
        Setting::set('maintenance_message', $message);
        AuditLog::record(Auth::id(), $enabled ? 'maintenance_enabled' : 'maintenance_disabled');

        redirectWithMessage('/admin/maintenance', $enabled ? 'Maintenance activée : les visiteurs voient la page d\'attente.' : 'Site rouvert aux visiteurs.');
    }

    // Purge de storage/tmp : la base SQLite (storage/database) et les sauvegardes (storage/backups) ne sont jamais touchées.
    public function purge(): Response
    {
        $deleted = $this->maintenance->purgeTmp();
        AuditLog::record(Auth::id(), 'tmp_purged', "{$deleted} fichiers");

        redirectWithMessage('/admin/maintenance', "storage/tmp vidé : {$deleted} fichier(s) supprimé(s). La base de données est intacte.");
    }

    public function createBackup(): Response
    {
        try {
            $name = $this->maintenance->createBackup();
        } catch (PDOException $exception) {
            json(['error' => "La sauvegarde a échoué : {$exception->getMessage()}"], 500);
        }

        AuditLog::record(Auth::id(), 'backup_created', $name);

        redirectWithMessage('/admin/maintenance/backup', "Sauvegarde « {$name} » créée.");
    }

    public function download(string $id): Response
    {
        $path = $this->maintenance->backupPath($id);

        if ($path === null) {
            return view('errors.404', ['title' => 'Page introuvable'], 404);
        }

        return Response::download($path, basename($path));
    }

    public function deleteBackup(string $id): Response
    {
        $path = $this->maintenance->backupPath($id) ?? json(['error' => 'Sauvegarde introuvable.'], 404);
        unlink($path);
        AuditLog::record(Auth::id(), 'backup_deleted', basename($path));

        redirectWithMessage('/admin/maintenance/backup', 'Sauvegarde « ' . basename($path) . ' » supprimée.');
    }
}
