<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Facades\Auth;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\Category;
use App\Services\ImageStore;
use Core\Request;
use Core\Response;
use InvalidArgumentException;

// Module « Articles » du panel : CRUD complet (routes protégées par « auth » et « admin »).
final class AdminArticleController
{
    public function __construct(private readonly Request $request, private readonly ImageStore $images)
    {
    }

    public function index(): Response
    {
        $categoryId = (int) $this->request->query('categorie', 0);
        $query = trim((string) $this->request->query('recherche', ''));

        return view('admin.articles.index', [
            'title' => 'Articles',
            'articles' => Article::search($categoryId > 0 ? $categoryId : null, $query, 'recent', false),
            'categories' => Category::all(),
            'filters' => ['categorie' => $categoryId, 'recherche' => $query],
        ]);
    }

    public function create(): Response
    {
        return view('admin.articles.form', [
            'title' => 'Nouvel article',
            'article' => ['id' => null, 'nom' => '', 'categorie_id' => null, 'description' => '', 'prix' => '', 'disponible' => 1, 'image' => null, 'model' => null],
            'categories' => Category::all(),
            'models' => Article::MODELS,
        ]);
    }

    public function edit(string $id): Response
    {
        $article = Article::find((int) $id);

        if ($article === null) {
            return view('errors.404', ['title' => 'Page introuvable'], 404);
        }

        return view('admin.articles.form', [
            'title' => "Modifier « {$article['nom']} »",
            'article' => $article,
            'categories' => Category::all(),
            'models' => Article::MODELS,
        ]);
    }

    public function store(): Response
    {
        $data = $this->validated(null);
        $id = Article::create($data);
        AuditLog::record(Auth::id(), 'article_created', "n° {$id} : {$data['nom']}");

        redirectWithMessage('/admin/articles', "Article « {$data['nom']} » créé.");
    }

    public function update(string $id): Response
    {
        $article = Article::find((int) $id) ?? json(['error' => 'Article introuvable.'], 404);
        $data = $this->validated($article);
        Article::update($article['id'], $data);

        // L'ancienne image n'est plus utilisée : on libère la place.
        if ($article['image'] !== $data['image']) {
            $this->images->delete($article['image']);
        }

        AuditLog::record(Auth::id(), 'article_updated', "n° {$article['id']} : {$data['nom']}");

        redirectWithMessage('/admin/articles', "Article « {$data['nom']} » enregistré.");
    }

    public function toggle(string $id): Response
    {
        $article = Article::find((int) $id) ?? json(['error' => 'Article introuvable.'], 404);
        Article::toggleAvailability($article['id']);
        $state = $article['disponible'] ? 'indisponible (masqué du site)' : 'disponible (visible sur le site)';

        redirectWithMessage('/admin/articles', "« {$article['nom']} » est maintenant {$state}.");
    }

    public function delete(string $id): Response
    {
        $article = Article::find((int) $id) ?? json(['error' => 'Article introuvable.'], 404);
        Article::delete($article['id']);
        $this->images->delete($article['image']);
        AuditLog::record(Auth::id(), 'article_deleted', "n° {$article['id']} : {$article['nom']}");

        redirectWithMessage('/admin/articles', "Article « {$article['nom']} » supprimé.");
    }

    // Contrôle du formulaire ; en cas d'erreur, la réponse 422 part avec un message affiché en rouge sous le formulaire.
    private function validated(?array $current): array
    {
        $input = $this->request->input();
        $nom = trim((string) ($input['nom'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        // Virgule acceptée : on écrit « 12,50 » en français.
        $prix = str_replace([',', ' ', "\u{00A0}"], ['.', '', ''], trim((string) ($input['prix'] ?? '')));
        $model = (string) ($input['model'] ?? '');

        if ($nom === '' || mb_strlen($nom) > 100) {
            json(['error' => 'Le nom est obligatoire (100 caractères maximum).'], 422);
        }

        if (Category::find((int) ($input['categorie_id'] ?? 0)) === null) {
            json(['error' => 'Choisissez une catégorie dans la liste.'], 422);
        }

        if (!is_numeric($prix) || (float) $prix < 0) {
            json(['error' => 'Le prix doit être un nombre positif, par exemple 129,90.'], 422);
        }

        if (mb_strlen($description) > 2000) {
            json(['error' => 'La description doit faire 2 000 caractères maximum.'], 422);
        }

        if ($model !== '' && !array_key_exists($model, Article::MODELS)) {
            json(['error' => 'Modèle 3D inconnu.'], 422);
        }

        $image = $current['image'] ?? null;

        if (($input['supprimer_image'] ?? '') === '1') {
            $image = null;
        }

        $file = $this->request->file('image');

        if ($file !== null) {
            try {
                $image = $this->images->store($file);
            } catch (InvalidArgumentException $exception) {
                json(['error' => $exception->getMessage()], 422);
            }
        }

        return [
            'nom' => $nom,
            'categorie_id' => (int) $input['categorie_id'],
            'description' => $description,
            'prix' => round((float) $prix, 2),
            'disponible' => ($input['disponible'] ?? '0') === '1' ? 1 : 0,
            'image' => $image,
            'model' => $model === '' ? null : $model,
        ];
    }
}
