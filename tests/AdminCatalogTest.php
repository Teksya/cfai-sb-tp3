<?php

declare(strict_types=1);

use App\Facades\DB;
use App\Models\Article;
use App\Models\Message;

const VALID_ARTICLE = ['nom' => 'Banc de jardin', 'categorie_id' => '1', 'description' => 'Banc en chêne.', 'prix' => '249,90', 'disponible' => '1', 'model' => ''];

// Petite image PNG valide (1 × 1 pixel), écrite dans un fichier temporaire pour l'envoi.
function pngFile(): string
{
    $path = sys_get_temp_dir() . '/atelier-test-' . random_int(1, PHP_INT_MAX) . '.png';
    file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));

    return $path;
}

function admin(): Browser
{
    return loggedIn(createUser(['role' => 'admin']));
}

return [
    'les modules Articles, Catégories et Messages sont réservés aux administrateurs' => function () {
        $messageId = Message::create('Camille', 'camille@example.test', 'Bonjour, un devis ?');
        $pages = ['/admin/articles', '/admin/articles/new', '/admin/articles/1/edit', '/admin/categories', '/admin/messages', "/admin/messages/{$messageId}"];
        $browser = admin();
        $user = loggedIn(createUser());

        foreach ($pages as $page) {
            assertSame(200, $browser->get($page)['status'], $page);
            assertSame(403, $user->get($page)['status'], $page);
        }

        assertSame(403, $user->json('/api/admin/articles/1/delete')['status']);
        assertSame(403, $user->json('/api/admin/categories', ['nom' => 'Pirate'])['status']);
    },

    'la liste des articles montre tous les articles avec leur catégorie, le total, une recherche et un filtre' => function () {
        DB::connection()->exec('UPDATE articles SET disponible = 0 WHERE id = 2');
        $browser = admin();
        $list = $browser->get('/admin/articles')['body'];

        assertTrue(str_contains($list, '5 articles'), 'Total attendu, articles indisponibles compris.');
        assertTrue(str_contains($list, "Lampe d&#039;appoint en chêne") && str_contains($list, 'indisponible'), "L'article indisponible reste géré dans le panel.");
        assertTrue(str_contains($list, 'Luminaire') && str_contains($list, "389,00\u{00A0}€"), 'Catégorie (jointure) et prix en euros attendus.');
        assertTrue(str_contains($browser->get('/admin/articles?recherche=tabouret')['body'], '1 article (filtrés)'), 'La recherche filtre la liste.');
        assertTrue(str_contains($browser->get('/admin/articles?categorie=1')['body'], '3 articles (filtrés)'), 'Le filtre par catégorie réduit la liste.');
    },

    'créer un article valide l\'enregistre et affiche un succès vert une seule fois' => function () {
        $browser = admin();

        assertSame(['redirect' => '/admin/articles'], $browser->json('/api/admin/articles', VALID_ARTICLE)['json']);
        $article = DB::connection()->query("SELECT * FROM articles WHERE nom = 'Banc de jardin'")->fetch();
        assertSame(249.9, $article['prix'], 'La virgule décimale est acceptée.');
        assertSame(1, $article['categorie_id']);
        assertSame(date('Y-m-d H'), substr($article['date_creation'], 0, 13), 'Date de création à l\'heure française.');

        $list = $browser->get('/admin/articles')['body'];
        assertTrue(str_contains($list, 'Article « Banc de jardin » créé.') && str_contains($list, 'text-ok'), 'Succès vert attendu.');
        assertTrue(!str_contains($browser->get('/admin/articles')['body'], 'Article « Banc de jardin » créé.'), 'Le message ne revient pas.');
        assertSame(200, (new Browser())->get("/article/{$article['id']}")['status'], 'Un article disponible apparaît sur le site.');
    },

    'une saisie incorrecte est refusée avec un message d\'erreur' => function () {
        $browser = admin();
        $cases = [
            ['nom' => ''],
            ['categorie_id' => '999'],
            ['prix' => 'gratuit'],
            ['prix' => '-5'],
            ['model' => 'fusee'],
        ];

        foreach ($cases as $override) {
            $response = $browser->json('/api/admin/articles', $override + VALID_ARTICLE);
            assertSame(422, $response['status'], json_encode($override));
            assertTrue(isset($response['json']['error']), 'Message d\'erreur attendu.');
        }

        assertSame(5, (int) DB::connection()->query('SELECT COUNT(*) FROM articles')->fetchColumn(), 'Rien n\'est enregistré.');
    },

    'le formulaire de modification est pré-rempli et l\'enregistrement met l\'article à jour' => function () {
        $browser = admin();
        $form = $browser->get('/admin/articles/1/edit')['body'];

        assertTrue(str_contains($form, 'value="Table basse en noyer"') && str_contains($form, 'value="389,00"'), 'Valeurs actuelles attendues.');
        assertTrue(str_contains($form, '<option value="1" selected>Meuble</option>'), 'Catégorie actuelle sélectionnée.');

        assertSame(['redirect' => '/admin/articles'], $browser->json('/api/admin/articles/1', ['nom' => 'Table basse en noyer massif', 'prix' => '399'] + VALID_ARTICLE)['json']);
        assertSame('Table basse en noyer massif', Article::find(1)['nom']);
        assertSame(399.0, Article::find(1)['prix']);
        assertTrue(str_contains($browser->get('/admin/articles')['body'], 'enregistré.'), 'Succès attendu.');
    },

    'la bascule de disponibilité masque puis réaffiche un article sur le site' => function () {
        $browser = admin();

        assertSame(['redirect' => '/admin/articles'], $browser->json('/api/admin/articles/3/toggle')['json']);
        assertSame(0, Article::find(3)['disponible']);
        assertSame(404, (new Browser())->get('/article/3')['status']);

        $browser->json('/api/admin/articles/3/toggle');
        assertSame(1, Article::find(3)['disponible']);
        assertSame(200, (new Browser())->get('/article/3')['status']);
    },

    'la suppression retire l\'article, demande une confirmation et affiche un succès' => function () {
        $browser = admin();

        assertTrue(str_contains($browser->get('/admin/articles')['body'], 'data-confirm="Supprimer définitivement'), 'Fenêtre de confirmation attendue.');
        assertSame(['redirect' => '/admin/articles'], $browser->json('/api/admin/articles/5/delete')['json']);
        assertSame(null, Article::find(5));
        assertTrue(str_contains($browser->get('/admin/articles')['body'], 'supprimé.'), 'Succès attendu.');
        assertSame(404, $browser->json('/api/admin/articles/5/delete')['status']);
    },

    "une image envoyée est vérifiée, hébergée par le site, puis supprimée avec l'article" => function () {
        $browser = admin();
        $fake = sys_get_temp_dir() . '/atelier-faux.png';
        file_put_contents($fake, '<?php echo "pas une image"; ?>');

        assertSame(422, $browser->multipart('/api/admin/articles', VALID_ARTICLE, ['image' => $fake])['status'], 'Un faux PNG est refusé.');
        assertSame(['redirect' => '/admin/articles'], $browser->multipart('/api/admin/articles', VALID_ARTICLE, ['image' => pngFile()])['json']);

        $article = DB::connection()->query("SELECT * FROM articles WHERE nom = 'Banc de jardin'")->fetch();
        $path = app()->basePath("public/assets/img/articles/{$article['image']}");
        assertTrue(str_starts_with($article['image'], 'upload-') && str_ends_with($article['image'], '.png') && is_file($path), 'Image rangée sous un nom aléatoire.');
        assertSame(200, $browser->get("/assets/img/articles/{$article['image']}")['status']);

        $browser->json("/api/admin/articles/{$article['id']}/delete");
        // is_file() garde en cache sa réponse précédente : on la vide avant de revérifier.
        clearstatcache();
        assertTrue(!is_file($path), "L'image envoyée part avec l'article.");
        assertTrue(is_file(app()->basePath('public/assets/img/articles/table.svg')), 'Les images livrées avec le site ne sont jamais supprimées.');
    },

    'les messages listent les non lus ; ouvrir un message le marque comme lu' => function () {
        $id = Message::create('Camille', 'camille@example.test', 'Bonjour, je voudrais une table basse sur mesure en noyer, 120 cm.');
        Message::create('Louis', 'louis@example.test', 'Faites-vous de la restauration ?');
        $browser = admin();
        $list = $browser->get('/admin/messages')['body'];

        assertTrue(str_contains($list, '2 messages') && str_contains($list, '2 non lus'), 'Compteur des non lus attendu.');
        assertTrue(str_contains($list, 'camille@example.test') && str_contains($list, date('d/m/Y')), 'Nom, e-mail, extrait et date attendus.');
        assertTrue(str_contains($browser->get("/admin/messages/{$id}")['body'], 'table basse sur mesure'), 'Message complet attendu.');
        assertSame(1, Message::find($id)['lu']);
        assertTrue(str_contains($browser->get('/admin/messages')['body'], '1 non lu'), 'Le compteur baisse.');
    },

    'la suppression d\'un message demande une confirmation et met la liste à jour' => function () {
        $id = Message::create('Camille', 'camille@example.test', 'Bonjour, un devis ?');
        $browser = admin();

        assertTrue(str_contains($browser->get('/admin/messages')['body'], 'data-confirm="Supprimer définitivement le message'), 'Confirmation attendue.');
        assertSame(['redirect' => '/admin/messages'], $browser->json("/api/admin/messages/{$id}/delete")['json']);
        assertSame(null, Message::find($id));
        assertTrue(str_contains($browser->get('/admin/messages')['body'], 'Message de Camille supprimé.'), 'Succès attendu.');
    },

    "les catégories se créent, se renomment, et une catégorie utilisée ne peut pas être supprimée" => function () {
        $browser = admin();

        assertSame(['redirect' => '/admin/categories'], $browser->json('/api/admin/categories', ['nom' => 'Jouets'])['json']);
        assertSame(409, $browser->json('/api/admin/categories', ['nom' => 'Jouets'])['status'], 'Doublon refusé.');
        assertSame(422, $browser->json('/api/admin/categories', ['nom' => ''])['status']);
        assertSame(['redirect' => '/admin/categories'], $browser->json('/api/admin/categories/4', ['nom' => 'Déco'])['json']);
        assertTrue(str_contains((new Browser())->get('/creations')['body'], '>Déco</option>'), 'Le site lit le nouveau nom par jointure.');

        $refused = $browser->json('/api/admin/categories/1/delete');
        assertSame(409, $refused['status']);
        assertTrue(str_contains($refused['json']['error'], 'utilisée par 3 article(s)'), 'Explication attendue.');
        assertSame(['redirect' => '/admin/categories'], $browser->json('/api/admin/categories/4/delete')['json']);
    },

    'le tableau de bord affiche les articles disponibles, les catégories et les messages non lus' => function () {
        DB::connection()->exec('UPDATE articles SET disponible = 0 WHERE id = 1');
        Message::create('Camille', 'camille@example.test', 'Bonjour, un devis ?');
        $body = admin()->get('/admin')['body'];

        assertTrue(preg_match('#articles disponibles</p>\s*<p class="mt-2 text-3xl font-semibold">4</p>#', $body) === 1, '4 articles disponibles attendus.');
        assertTrue(preg_match('#catégories</p>\s*<p class="mt-2 text-3xl font-semibold">4</p>#', $body) === 1, '4 catégories attendues.');
        assertTrue(preg_match('#messages non lus</p>\s*<p class="mt-2 text-3xl font-semibold text-accent">1</p>#', $body) === 1, '1 message non lu attendu.');
    },
];
