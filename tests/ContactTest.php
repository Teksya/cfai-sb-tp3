<?php

declare(strict_types=1);

use App\Facades\DB;

return [
    'un message de contact valide est enregistré dans la base' => function () {
        $response = (new Browser())->json('/api/contact', ['name' => 'Camille', 'email' => 'Camille@Example.test', 'message' => 'Bonjour, je voudrais un devis pour une table.']);

        assertSame(200, $response['status']);
        assertSame('Merci, votre message a bien été envoyé. Nous vous répondons sous 48 h.', $response['json']['message']);
        assertSame(
            ['nom' => 'Camille', 'email' => 'camille@example.test', 'message' => 'Bonjour, je voudrais un devis pour une table.'],
            DB::connection()->query('SELECT nom, email, message FROM messages')->fetch()
        );
    },

    'un message incomplet est refusé avec une erreur et rien n\'est enregistré' => function () {
        $browser = new Browser();

        assertSame(422, $browser->json('/api/contact', ['name' => '', 'email' => 'a@example.test', 'message' => 'Un message assez long.'])['status']);
        assertSame(422, $browser->json('/api/contact', ['name' => 'Camille', 'email' => 'pas-une-adresse', 'message' => 'Un message assez long.'])['status']);
        assertSame(422, $browser->json('/api/contact', ['name' => 'Camille', 'email' => 'a@example.test', 'message' => 'Court'])['status']);
        assertSame(0, (int) DB::connection()->query('SELECT COUNT(*) FROM messages')->fetchColumn());
    },

    'le formulaire de contact figure sur la page Contact et sur l\'accueil' => function () {
        $browser = new Browser();

        foreach (['/contact', '/'] as $page) {
            assertTrue(str_contains($browser->get($page)['body'], 'action="/api/contact" method="post"'), "Formulaire attendu sur {$page}.");
        }
    },
];
