<?php

declare(strict_types=1);

namespace App\Providers;

use App\Facades\Auth;
use App\Models\Message;
use App\Models\Setting;
use Core\Application;
use Core\View;

final class ViewServiceProvider
{
    public function __construct(private readonly Application $app)
    {
    }

    public function register(): void
    {
        $this->app->singleton(View::class, fn (Application $app) => new View(
            $app->basePath('resources/views'),
            $app->basePath('storage/tmp/views'),
        ));
    }

    // Le layout reçoit ses données d'ici : les vues n'appellent ni la session ni la base.
    public function boot(): void
    {
        // Menu du panel : module actif déduit de l'URL, pastille des messages non lus, bandeau de retour des actions.
        $this->app->make(View::class)->composer('layouts.admin', function (): array {
            $module = explode('/', substr(request()->path(), strlen('/admin/')))[0] ?: 'dashboard';

            return [
                'menu' => [
                    'Vue d\'ensemble' => ['dashboard' => ['/admin', 'space_dashboard', 'Tableau de bord']],
                    'Catalogue' => ['articles' => ['/admin/articles', 'inventory_2', 'Articles'], 'categories' => ['/admin/categories', 'category', 'Catégories']],
                    'Clients' => ['messages' => ['/admin/messages', 'mail', 'Messages']],
                    'Comptes' => ['users' => ['/admin/users', 'group', 'Utilisateurs'], 'password' => ['/admin/password', 'key', 'Mot de passe']],
                    'Système' => ['emails' => ['/admin/emails', 'outgoing_mail', 'E-mails'], 'maintenance' => ['/admin/maintenance', 'construction', 'Maintenance'], 'database' => ['/admin/database', 'database', 'Base de données']],
                ],
                'activeModule' => $module,
                'unreadMessages' => Message::unreadCount(),
                'adminName' => Auth::user()['name'] ?? '',
                // Message de retour des modules à liste, rangé sous le chemin de la page (voir redirectWithMessage()).
                'pageFlash' => in_array($module, ['articles', 'categories', 'messages', 'maintenance'], true) ? flash(request()->path()) : [],
            ];
        });

        $this->app->make(View::class)->composer('layouts.app', function (): array {
            $isAdmin = Auth::isAdmin();

            return [
                'currentUser' => Auth::user(),
                'isAdmin' => $isAdmin,
                'maintenanceActive' => $isAdmin && Setting::get('maintenance') === '1',
                'cspNonce' => $this->app->has('csp.nonce') ? $this->app->make('csp.nonce') : '',
                'basePath' => request()->basePath(),
            ];
        });
    }
}
