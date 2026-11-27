<?php

declare(strict_types=1);

use App\Facades\DB;
use App\Facades\Mail;
use App\Models\Setting;
use App\Models\User;

const ADMIN_PAGES = ['/admin', '/admin/users', '/admin/password', '/admin/emails', '/admin/maintenance', '/admin/database'];

return [
    'un visiteur est renvoyé vers la connexion depuis le panel' => function () {
        $browser = new Browser();

        foreach (ADMIN_PAGES as $page) {
            $response = $browser->get($page);
            assertSame(302, $response['status'], $page);
            assertSame('/login', $response['location'], $page);
        }

        assertSame(401, $browser->json('/api/admin/password', [])['status']);
    },

    'un utilisateur normal reçoit une erreur 403' => function () {
        $browser = loggedIn(createUser());

        foreach (ADMIN_PAGES as $page) {
            assertSame(403, $browser->get($page)['status'], $page);
        }

        assertSame(403, $browser->json('/api/admin/maintenance', ['enabled' => '1'])['status']);
        assertTrue(!str_contains($browser->get('/')['body'], 'admin_panel_settings'), 'Le lien Admin est caché aux utilisateurs.');
    },

    'un administrateur voit les cinq pages du panel et le lien Admin' => function () {
        $browser = loggedIn(createUser(['role' => 'admin']));

        foreach (ADMIN_PAGES as $page) {
            assertSame(200, $browser->get($page)['status'], $page);
        }

        assertTrue(str_contains($browser->get('/')['body'], 'admin_panel_settings'), "Le lien Admin s'affiche.");
    },

    "l'administrateur change le rôle d'un compte, mais pas le sien" => function () {
        $admin = createUser(['role' => 'admin']);
        $user = createUser();
        $browser = loggedIn($admin);

        assertSame(['redirect' => '/admin/users'], $browser->json("/api/admin/users/{$user['id']}/role", ['role' => 'admin'])['json']);
        assertSame('admin', User::find($user['id'])['role']);
        assertSame(422, $browser->json("/api/admin/users/{$user['id']}/role", ['role' => 'root'])['status']);
        assertSame(422, $browser->json("/api/admin/users/{$admin['id']}/role", ['role' => 'user'])['status']);
        assertSame('admin', User::find($admin['id'])['role']);
    },

    "un compte rétrogradé perd l'accès sans se reconnecter" => function () {
        $user = createUser(['role' => 'admin']);
        $browser = loggedIn($user);
        User::setRole($user['id'], 'user');

        assertSame(403, $browser->get('/admin')['status']);
    },

    "l'administrateur supprime un compte, mais pas le sien" => function () {
        $admin = createUser(['role' => 'admin']);
        $user = createUser();
        $browser = loggedIn($admin);

        assertSame(['redirect' => '/admin/users'], $browser->json("/api/admin/users/{$user['id']}/delete")['json']);
        assertSame(null, User::find($user['id']));
        assertSame(422, $browser->json("/api/admin/users/{$admin['id']}/delete")['status']);
        assertSame(404, $browser->json('/api/admin/users/999999/delete')['status']);
    },

    "l'administrateur définit le mot de passe d'un utilisateur" => function () {
        $user = createUser();
        $browser = loggedIn(createUser(['role' => 'admin']));

        assertSame(422, $browser->json('/api/admin/password', ['user_id' => $user['id'], 'password' => 'court'])['status']);
        assertSame(422, $browser->json('/api/admin/password', ['user_id' => 0, 'password' => 'nouveau-mdp'])['status']);
        assertSame(200, $browser->json('/api/admin/password', ['user_id' => $user['id'], 'password' => 'nouveau-mdp'])['status']);

        assertTrue(password_verify('nouveau-mdp', User::find($user['id'])['password_hash']), 'Le nouveau mot de passe est enregistré.');
        assertSame(['redirect' => '/profile'], (new Browser())->json('/api/auth/login', ['email' => $user['email'], 'password' => 'nouveau-mdp'])['json']);
    },

    "l'e-mail de test est écrit dans le journal quand aucun envoi n'est configuré" => function () {
        $browser = loggedIn(createUser(['role' => 'admin']));

        assertSame(422, $browser->json('/api/admin/emails/test', ['email' => 'pas-une-adresse'])['status']);
        assertSame(
            ['message' => "Aucun envoi n'est configuré : l'e-mail a été écrit dans le journal (storage/logs/)."],
            $browser->json('/api/admin/emails/test', ['email' => 'test@example.test'])['json']
        );
    },

    'la configuration SMTP est enregistrée et le mot de passe gardé quand le champ est vide' => function () {
        $browser = loggedIn(createUser(['role' => 'admin']));
        $smtp = ['host' => 'mail.example.test', 'port' => '465', 'encryption' => 'ssl', 'username' => 'site@example.test'];

        assertSame(422, $browser->json('/api/admin/emails/smtp', ['host' => 'smtp://mail.example.test'] + $smtp)['status']);
        assertSame(422, $browser->json('/api/admin/emails/smtp', ['username' => 'site'] + $smtp)['status']);
        assertSame(['redirect' => '/admin/emails'], $browser->json('/api/admin/emails/smtp', $smtp + ['password' => 'secret-smtp'])['json']);
        $browser->json('/api/admin/emails/smtp', ['port' => '587', 'encryption' => 'tls'] + $smtp + ['password' => '']);

        assertSame('587', Setting::get('smtp_port'));
        assertSame('secret-smtp', Setting::get('smtp_password'));
        assertSame('smtp', Mail::transport());
        assertTrue(!str_contains($browser->get('/admin/emails')['body'], 'secret-smtp'), "Le mot de passe n'est jamais renvoyé à la page.");
    },

    "un serveur SMTP injoignable renvoie une erreur et n'interrompt pas le site" => function () {
        $browser = loggedIn(createUser(['role' => 'admin']));
        $browser->json('/api/admin/emails/smtp', ['host' => '127.0.0.1', 'port' => '1', 'encryption' => 'tls', 'username' => 'site@example.test']);

        assertSame(502, $browser->json('/api/admin/emails/test', ['email' => 'test@example.test'])['status']);
    },

    'la maintenance ferme le site aux visiteurs mais pas aux administrateurs' => function () {
        $admin = createUser(['role' => 'admin']);
        $adminBrowser = loggedIn($admin);
        $visitor = new Browser();
        $user = loggedIn(createUser());

        assertSame(['redirect' => '/admin/maintenance'], $adminBrowser->json('/api/admin/maintenance', ['enabled' => '1', 'message' => 'Retour vers 14 h.'])['json']);

        $page = $visitor->get('/creations');
        assertSame(503, $page['status']);
        assertTrue(str_contains($page['body'], 'Retour vers 14 h.'), 'Le message est affiché.');
        assertSame(503, $visitor->get('/api/me')['status']);
        assertSame(503, $user->get('/profile')['status']);
        assertSame(200, $visitor->get('/login')['status']);
        assertSame(200, $adminBrowser->get('/creations')['status']);
        assertTrue(str_contains($adminBrowser->get('/')['body'], 'Mode maintenance actif'), "L'administrateur voit le bandeau.");
        assertSame(['redirect' => '/admin'], (new Browser())->json('/api/auth/login', ['email' => $admin['email'], 'password' => TEST_PASSWORD])['json']);

        $adminBrowser->json('/api/admin/maintenance', ['enabled' => '0']);
        assertSame(200, $visitor->get('/creations')['status']);
    },

    'les actions du panel sont inscrites dans le journal d\'audit' => function () {
        $user = createUser();
        $browser = loggedIn(createUser(['role' => 'admin']));
        $browser->json('/api/admin/password', ['user_id' => $user['id'], 'password' => 'nouveau-mdp']);
        $browser->json('/api/admin/maintenance', ['enabled' => '1']);

        assertSame(
            ['password_reset_by_admin', 'maintenance_enabled'],
            DB::connection()->query("SELECT action FROM audit_logs WHERE action != 'login' ORDER BY id")->fetchAll(PDO::FETCH_COLUMN)
        );
    },

    'le module Base de données affiche la taille, les tables et leur nombre de lignes' => function () {
        $body = loggedIn(createUser(['role' => 'admin']))->get('/admin/database')['body'];

        assertTrue(str_contains($body, 'storage/database/testing.sqlite'), 'Chemin de la base attendu.');
        assertTrue(preg_match('#<td class="py-2.5 pr-4 font-mono">articles</td>\s*<td[^>]*>5</td>#', $body) === 1, '5 articles attendus.');
        assertTrue(preg_match('#<td class="py-2.5 pr-4 font-mono">categories</td>\s*<td[^>]*>4</td>#', $body) === 1, '4 catégories attendues.');
        assertTrue(str_contains($body, 'Aucune erreur'), 'Base saine au départ.');
    },

    'une clé étrangère cassée est détectée et affichée en rouge avec le détail' => function () {
        $pdo = DB::connection();
        $pdo->exec('PRAGMA foreign_keys = OFF');
        $pdo->exec("INSERT INTO articles (id, nom, categorie_id, prix) VALUES (40, 'Orphelin', 999, 10)");
        $pdo->exec('PRAGMA foreign_keys = ON');

        $body = loggedIn(createUser(['role' => 'admin']))->get('/admin/database')['body'];
        assertTrue(str_contains($body, 'Erreurs détectées'), 'Erreur attendue.');
        assertTrue(str_contains($body, 'articles n° 40 → categories introuvable'), 'Détail de la ligne fautive attendu.');
    },

    "l'optimisation compacte la base puis affiche un succès sur l'état rafraîchi" => function () {
        $browser = loggedIn(createUser(['role' => 'admin']));

        assertSame(['redirect' => '/admin/database'], $browser->json('/api/admin/database/optimize')['json']);
        $page = $browser->get('/admin/database')['body'];
        assertTrue(str_contains($page, 'Base optimisée (VACUUM + ANALYZE)'), 'Message de succès attendu.');
        assertTrue(!str_contains($browser->get('/admin/database')['body'], 'Base optimisée'), 'Le message ne s\'affiche qu\'une fois.');
        assertSame(403, loggedIn(createUser())->json('/api/admin/database/optimize')['status']);
    },

    'la purge de storage/tmp vide les fichiers temporaires mais jamais la base SQLite' => function () {
        $folder = config('maintenance.tmp_path') . '/purge-test';
        is_dir($folder) || mkdir($folder, 0775, true);
        file_put_contents("{$folder}/cache.txt", 'temporaire');
        $browser = loggedIn(createUser(['role' => 'admin']));

        assertSame(['redirect' => '/admin/maintenance'], $browser->json('/api/admin/maintenance/purge')['json']);
        assertTrue(!file_exists("{$folder}/cache.txt") && !is_dir($folder), 'Le fichier temporaire doit être supprimé.');
        assertTrue(is_file(config('database.path')), 'La base SQLite doit survivre à la purge.');
        assertSame(5, (int) DB::connection()->query('SELECT COUNT(*) FROM articles')->fetchColumn(), 'Les données sont intactes.');
        assertTrue(is_file(config('maintenance.tmp_path') . '/.gitkeep'), '.gitkeep garde le dossier dans le dépôt.');
        assertTrue(str_contains($browser->get('/admin/maintenance')['body'], 'La base de données est intacte.'), 'Message de succès attendu.');
    },

    'le module Maintenance propose Système, Journaux, Sauvegarde et le nombre de fichiers à purger' => function () {
        file_put_contents(config('maintenance.tmp_path') . '/compte.txt', 'x');
        $browser = loggedIn(createUser(['role' => 'admin']));
        $page = $browser->get('/admin/maintenance')['body'];

        foreach (['Système', 'Journaux', 'Sauvegarde', 'Purger storage/tmp ('] as $tool) {
            assertTrue(str_contains($page, $tool), "Outil « {$tool} » attendu.");
        }

        $system = $browser->get('/admin/maintenance/system')['body'];
        assertTrue(str_contains($system, PHP_VERSION) && str_contains($system, 'pdo_sqlite') && str_contains($system, 'Europe/Paris'), 'État du système attendu.');
    },

    'le journal de connexion trace les connexions réussies et les échecs' => function () {
        $admin = createUser(['role' => 'admin']);
        // Un autre compte : une connexion réussie efface les échecs de son propre compte.
        (new Browser())->json('/api/auth/login', ['email' => 'intrus@example.test', 'password' => 'mauvais']);
        $logs = loggedIn($admin)->get('/admin/maintenance/logs')['body'];

        assertTrue(str_contains($logs, $admin['email']) && str_contains($logs, '>Connexion<'), 'Connexion réussie attendue dans le journal.');
        assertTrue(str_contains($logs, '1 sur la dernière heure'), "L'échec de connexion est compté.");
        assertTrue(!str_contains($logs, 'mauvais'), 'Aucun mot de passe dans le journal.');
    },

    'une sauvegarde se crée, se télécharge et se supprime, à l\'abri de la purge' => function () {
        $browser = loggedIn(createUser(['role' => 'admin']));
        $before = glob(config('maintenance.backup_path') . '/sauvegarde-*.sqlite') ?: [];

        assertSame(['redirect' => '/admin/maintenance/backup'], $browser->json('/api/admin/maintenance/backup')['json']);
        $created = array_values(array_diff(glob(config('maintenance.backup_path') . '/sauvegarde-*.sqlite') ?: [], $before));
        assertSame(1, count($created), 'Une sauvegarde de plus attendue.');
        $name = basename($created[0]);
        $id = basename($name, '.sqlite');
        assertTrue(str_contains($browser->get('/admin/maintenance/backup')['body'], "Sauvegarde « {$name} » créée."), 'Succès vert attendu.');

        $download = $browser->get("/admin/maintenance/backup/{$id}/download");
        assertSame(200, $download['status']);
        assertTrue(str_starts_with($download['body'], 'SQLite format 3'), 'Le fichier téléchargé est une base SQLite.');
        assertSame(404, $browser->get('/admin/maintenance/backup/..%2F..%2F.env/download')['status'], 'Aucun fichier hors des sauvegardes.');
        assertSame(403, loggedIn(createUser())->get("/admin/maintenance/backup/{$id}/download")['status']);

        $browser->json('/api/admin/maintenance/purge');
        clearstatcache();
        assertTrue(is_file(config('maintenance.backup_path') . "/{$name}"), 'La purge ne touche pas les sauvegardes.');

        assertSame(['redirect' => '/admin/maintenance/backup'], $browser->json("/api/admin/maintenance/backup/{$id}/delete")['json']);
        clearstatcache();
        assertTrue(!is_file(config('maintenance.backup_path') . "/{$name}"), 'Sauvegarde supprimée.');
    },
];
