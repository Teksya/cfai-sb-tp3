<?php

declare(strict_types=1);

namespace App\Models;

use App\Facades\DB;

final class AuditLog
{
    // Libellés lisibles des actions, pour le journal du module Maintenance.
    public const LABELS = [
        'login' => 'Connexion',
        'password_changed' => 'Mot de passe changé',
        'password_reset' => 'Mot de passe réinitialisé',
        'password_reset_by_admin' => 'Mot de passe défini par un admin',
        'two_factor_enabled' => 'Double authentification activée',
        'two_factor_disabled' => 'Double authentification désactivée',
        'role_changed' => 'Rôle modifié',
        'user_deleted' => 'Compte supprimé',
        'smtp_updated' => 'Serveur SMTP modifié',
        'maintenance_enabled' => 'Maintenance activée',
        'maintenance_disabled' => 'Maintenance désactivée',
        'tmp_purged' => 'storage/tmp purgé',
        'backup_created' => 'Sauvegarde créée',
        'backup_deleted' => 'Sauvegarde supprimée',
        'database_optimized' => 'Base optimisée',
        'article_created' => 'Article créé',
        'article_updated' => 'Article modifié',
        'article_deleted' => 'Article supprimé',
        'category_created' => 'Catégorie créée',
        'category_renamed' => 'Catégorie renommée',
        'category_deleted' => 'Catégorie supprimée',
        'message_deleted' => 'Message supprimé',
    ];

    public static function record(int $userId, string $action, ?string $details = null): void
    {
        DB::connection()
            ->prepare('INSERT INTO audit_logs (user_id, action, details, ip_address, created_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([$userId, $action, $details, request()->ip(), date('Y-m-d H:i:s')]);
    }

    // Avec l'auteur de chaque action (LEFT JOIN : un compte supprimé laisse une trace anonyme).
    public static function latest(int $count): array
    {
        $statement = DB::connection()->prepare(
            'SELECT l.*, u.name AS user_name, u.email AS user_email FROM audit_logs l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT ?'
        );
        $statement->execute([$count]);

        return $statement->fetchAll();
    }
}
