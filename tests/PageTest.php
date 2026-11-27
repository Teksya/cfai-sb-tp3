<?php

declare(strict_types=1);

use App\Facades\DB;

return [
    "l'accueil s'affiche même avec un catalogue vide" => function () {
        DB::connection()->exec('DELETE FROM articles');

        assertSame(200, (new Browser())->get('/')['status']);
        assertSame(200, (new Browser())->get('/creations')['status']);
    },

    'un visiteur accède aux pages de connexion et d\'inscription' => function () {
        $browser = new Browser();

        assertSame(200, $browser->get('/login')['status']);
        assertSame(200, $browser->get('/register')['status']);
    },

    'un utilisateur connecté est renvoyé vers son profil depuis connexion et inscription' => function () {
        $browser = loggedIn(createUser());

        foreach (['/login', '/register'] as $path) {
            $response = $browser->get($path);
            assertSame(302, $response['status'], $path);
            assertSame('/profile', $response['location'], $path);
        }
    },

    'les pages légales sont publiques et liées depuis le pied de page de chaque page' => function () {
        $browser = new Browser();
        $titles = ['/legal' => 'Mentions légales', '/terms' => 'Conditions générales', '/privacy' => 'Politique de confidentialité'];

        foreach ($titles as $path => $title) {
            $response = $browser->get($path);
            assertSame(200, $response['status'], $path);
            assertTrue(str_contains($response['body'], "<title>{$title} · L'Atelier du Gier</title>"), "Titre attendu sur {$path}.");
        }

        foreach (['/', '/creations', '/contact', '/login', '/page-inexistante'] as $page) {
            $body = $browser->get($page)['body'];

            foreach (array_keys($titles) as $path) {
                assertTrue(str_contains($body, "href=\"{$path}\""), "Lien {$path} attendu dans le pied de page de {$page}.");
            }
        }
    },

    "la politique de confidentialité cite les sous-traitants et l'unique cookie" => function () {
        $body = (new Browser())->get('/privacy')['body'];

        foreach (['Stalwart', 'Google Fonts', 'PHPSESSID', 'CNIL'] as $mention) {
            assertTrue(str_contains($body, $mention), "{$mention} doit figurer dans la politique de confidentialité.");
        }
    },

    'un visiteur est renvoyé vers la connexion depuis les pages protégées' => function () {
        $browser = new Browser();

        foreach (['/profile', '/admin', '/admin/users'] as $path) {
            assertSame('/login', $browser->get($path)['location'], $path);
        }
    },
];
