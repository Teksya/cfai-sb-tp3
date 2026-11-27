<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use Core\Request;
use Core\Response;

final class PageController
{
    public function __construct(private readonly Request $request)
    {
    }

    public function home(): Response
    {
        return view('home', [
            'title' => 'Accueil',
            'latestArticles' => Article::latest(3),
            // Toutes les créations disponibles, présentées une à une dans la visite 3D de l'atelier.
            'showcase' => Article::search(null, '', 'recent'),
        ]);
    }

    // Filtre, recherche et tri arrivent dans l'URL (formulaire GET) : la page reste partageable et marche sans JavaScript.
    public function creations(): Response
    {
        $categoryId = (int) $this->request->query('categorie', 0);
        $query = trim((string) $this->request->query('recherche', ''));
        $sort = (string) $this->request->query('tri', 'recent');

        return view('creations.index', [
            'title' => 'Nos créations',
            'articles' => Article::search($categoryId > 0 ? $categoryId : null, $query, $sort),
            'categories' => Category::all(),
            'filters' => ['categorie' => $categoryId, 'recherche' => $query, 'tri' => array_key_exists($sort, Article::SORTS) ? $sort : 'recent'],
        ]);
    }

    public function article(string $id): Response
    {
        $article = Article::findAvailable((int) $id);

        if ($article === null) {
            return $this->notFound();
        }

        return view('creations.show', [
            'title' => $article['nom'],
            'article' => $article,
        ]);
    }

    public function contact(): Response
    {
        return view('contact', ['title' => 'Contact']);
    }

    public function legalNotice(): Response
    {
        return view('legal.notice', ['title' => 'Mentions légales']);
    }

    public function terms(): Response
    {
        return view('legal.terms', ['title' => 'Conditions générales']);
    }

    public function privacy(): Response
    {
        return view('legal.privacy', ['title' => 'Politique de confidentialité']);
    }

    public function notFound(): Response
    {
        if ($this->request->isApi()) {
            json(['error' => 'Route introuvable.'], 404);
        }

        return view('errors.404', ['title' => 'Page introuvable'], 404);
    }
}
