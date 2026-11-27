<?php

declare(strict_types=1);

use App\Facades\DB;

// Noms des articles affichés sur une page, dans l'ordre (cartes de la liste ou de l'accueil).
function articleNames(string $body): array
{
    preg_match_all('#group-hover:text-accent">([^<]+)</span>#', $body, $matches);

    return array_map(fn (string $name) => html_entity_decode($name, ENT_QUOTES), $matches[1]);
}

// Article indisponible ajouté pour le test : il ne doit jamais apparaître sur le site.
function addUnavailableArticle(): void
{
    DB::connection()->exec("INSERT INTO articles (id, nom, categorie_id, description, prix, disponible, date_creation, model) VALUES (6, 'Lampe Fourvière', 2, 'En restauration.', 260, 0, '2026-11-20 10:00:00', 'lampe')");
}

return [
    "l'accueil présente les 3 dernières créations disponibles" => function () {
        addUnavailableArticle();
        $body = (new Browser())->get('/')['body'];

        assertTrue(str_contains($body, 'Nos dernières créations'), 'Section attendue sur l\'accueil.');
        assertSame(['Tabouret en chêne massif', 'Étagère murale en châtaignier', 'Planche de découpe en hêtre'], articleNames($body), 'La lampe indisponible, plus récente, ne doit pas apparaître.');
    },

    "l'accueil charge la scène 3D de l'atelier, servie par le site lui-même" => function () {
        $browser = new Browser();
        $body = $browser->get('/')['body'];

        assertTrue(str_contains($body, '<script type="module" src="/assets/js/workshop.js"></script>'), 'Module de la scène attendu.');
        assertTrue(str_contains($body, 'data-js-only aria-label="Visite de l'), 'Sans JavaScript, la scène est masquée et l\'accueil classique reste lisible.');
        assertSame(200, $browser->get('/assets/vendor/three/three.module.min.js')['status']);
        assertTrue(str_contains($browser->get('/assets/js/workshop.js')['body'], "from '../vendor/three/three.module.min.js'"), 'Three.js est chargé en local, jamais depuis un CDN (CSP).');
    },

    "la visite 3D présente chaque création disponible, la présentation classique reste en secours" => function () {
        addUnavailableArticle();
        $browser = new Browser();
        $body = $browser->get('/')['body'];

        assertSame(5, substr_count($body, 'data-showcase="'), 'Une étape de la visite par création disponible.');
        assertTrue(!str_contains($body, 'data-seed="6"'), "L'article indisponible n'est pas exposé.");
        assertTrue(str_contains($body, 'data-units="10"'), '4 étapes d\'atelier + 5 créations + la conclusion.');
        assertSame(2, substr_count($body, 'data-tour-fallback'), 'Présentation et valeurs restent lisibles sans 3D.');
        assertSame(200, $browser->get('/assets/js/wood-worker.js')['status']);
    },

    'chaque article affiche son modèle 3D, avec une image ou une icône de secours' => function () {
        $browser = new Browser();
        $list = $browser->get('/creations')['body'];
        $page = $browser->get('/article/4')['body'];

        assertSame(5, substr_count($list, 'data-model="'), 'Un modèle 3D par article disponible.');
        assertTrue(str_contains($list, '<script type="module" src="/assets/js/gallery.js"></script>'), 'Rendu 3D des cartes attendu.');
        assertTrue(str_contains($page, 'data-model="etagere" data-seed="4" data-model-interactive'), 'La fiche permet de tourner autour de la pièce.');
        assertTrue(str_contains($page, '>forest</span>'), 'Sans image, une icône sert de secours si la 3D est indisponible.');
    },

    'la page Nos créations liste uniquement les articles disponibles, avec leur catégorie lue par jointure' => function () {
        addUnavailableArticle();
        $body = (new Browser())->get('/creations')['body'];

        assertSame(5, count(articleNames($body)));
        assertTrue(!in_array('Lampe Fourvière', articleNames($body), true), 'Un article indisponible ne doit pas être listé.');
        assertTrue(str_contains($body, 'Luminaire') && str_contains($body, "389,00\u{00A0}€"), 'Catégorie et prix en euros (2 décimales) attendus.');
    },

    'le filtre par catégorie est alimenté par la base et appliqué côté serveur' => function () {
        $browser = new Browser();
        $body = $browser->get('/creations')['body'];

        foreach (['Meuble', 'Luminaire', 'Objet', 'Décoration'] as $category) {
            assertTrue(str_contains($body, ">{$category}</option>"), "Catégorie {$category} attendue dans la liste déroulante.");
        }

        assertSame(["Lampe d'appoint en chêne"], articleNames($browser->get('/creations?categorie=2')['body']));
        assertSame([], articleNames($browser->get('/creations?categorie=4')['body']), 'Aucun article en Décoration.');
    },

    'la recherche par nom ignore la casse et prend % et _ au pied de la lettre' => function () {
        $browser = new Browser();

        assertSame(["Lampe d'appoint en chêne"], articleNames($browser->get('/creations?recherche=LAMPE')['body']));
        assertSame([], articleNames($browser->get('/creations?recherche=%25')['body']));
        assertSame([], articleNames($browser->get('/creations?recherche=_')['body']));
        assertSame([], articleNames($browser->get('/creations?recherche=' . urlencode("' OR 1=1 --"))['body']));
    },

    'le tri par prix est croissant ou décroissant' => function () {
        $browser = new Browser();

        assertSame(['Planche de découpe en hêtre', 'Tabouret en chêne massif', "Lampe d'appoint en chêne", 'Étagère murale en châtaignier', 'Table basse en noyer'], articleNames($browser->get('/creations?tri=prix-croissant')['body']));
        assertSame('Table basse en noyer', articleNames($browser->get('/creations?tri=prix-decroissant')['body'])[0]);
        assertSame(200, $browser->get('/creations?tri=inconnu&categorie=abc')['status'], 'Des paramètres invalides ne cassent pas la page.');
    },

    'filtre, recherche et tri se combinent' => function () {
        assertSame(['Table basse en noyer', 'Tabouret en chêne massif'], articleNames((new Browser())->get('/creations?categorie=1&recherche=ab&tri=prix-decroissant')['body']));
    },

    'chaque article disponible a sa fiche ; un article indisponible ou inconnu est introuvable' => function () {
        addUnavailableArticle();
        $browser = new Browser();
        $page = $browser->get('/article/1');

        assertSame(200, $page['status']);
        assertTrue(str_contains($page['body'], 'Table basse en noyer') && str_contains($page['body'], 'Meuble') && str_contains($page['body'], 'table.svg'), 'Nom, catégorie et image attendus.');
        assertSame(404, $browser->get('/article/6')['status']);
        assertSame(404, $browser->get('/article/999')['status']);
    },
];
