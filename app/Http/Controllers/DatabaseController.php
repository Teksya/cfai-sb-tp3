<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Facades\Auth;
use App\Models\AuditLog;
use App\Services\MaintenanceBase;
use Core\Response;
use PDOException;

// Module « Base de données » du panel (routes protégées par « auth » et « admin »).
final class DatabaseController
{
    public function __construct(private readonly MaintenanceBase $maintenance)
    {
    }

    public function show(): Response
    {
        return view('admin.database', [
            'title' => 'Base de données',
            'state' => $this->maintenance->state(),
            'check' => $this->maintenance->check(),
        ]);
    }

    public function optimize(): Response
    {
        try {
            $saved = $this->maintenance->optimize();
        } catch (PDOException $exception) {
            json(['error' => "L'optimisation a échoué : {$exception->getMessage()}"], 500);
        }

        AuditLog::record(Auth::id(), 'database_optimized', "{$saved} octets récupérés");

        // Le message s'affiche sur la page rechargée, avec l'état de la base rafraîchi.
        $_SESSION['flash'] = ['form' => '/admin/database/optimize', 'message' => 'Base optimisée (VACUUM + ANALYZE) : ' . humanSize($saved) . ' récupérés.'];
        json(['redirect' => '/admin/database']);
    }
}
