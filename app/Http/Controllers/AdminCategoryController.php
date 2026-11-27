<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Facades\Auth;
use App\Models\AuditLog;
use App\Models\Category;
use Core\Request;
use Core\Response;

// Module « Catégories » du panel (bonus) : liste, création, renommage, suppression si aucun article ne l'utilise.
final class AdminCategoryController
{
    public function __construct(private readonly Request $request)
    {
    }

    public function index(): Response
    {
        return view('admin.categories', [
            'title' => 'Catégories',
            'categories' => Category::allWithCounts(),
        ]);
    }

    public function store(): Response
    {
        $nom = $this->validatedName(null);
        Category::create($nom);
        AuditLog::record(Auth::id(), 'category_created', $nom);

        redirectWithMessage('/admin/categories', "Catégorie « {$nom} » créée.");
    }

    public function rename(string $id): Response
    {
        $category = Category::find((int) $id) ?? json(['error' => 'Catégorie introuvable.'], 404);
        $nom = $this->validatedName($category['id']);
        Category::rename($category['id'], $nom);
        AuditLog::record(Auth::id(), 'category_renamed', "{$category['nom']} → {$nom}");

        redirectWithMessage('/admin/categories', "Catégorie renommée en « {$nom} ».");
    }

    public function delete(string $id): Response
    {
        $category = Category::find((int) $id) ?? json(['error' => 'Catégorie introuvable.'], 404);
        $used = Category::articleCount($category['id']);

        // La clé étrangère l'interdirait de toute façon : on explique pourquoi avant que la base ne refuse.
        if ($used > 0) {
            json(['error' => "« {$category['nom']} » est utilisée par {$used} article(s) : changez-leur de catégorie avant de la supprimer."], 409);
        }

        Category::delete($category['id']);
        AuditLog::record(Auth::id(), 'category_deleted', $category['nom']);

        redirectWithMessage('/admin/categories', "Catégorie « {$category['nom']} » supprimée.");
    }

    private function validatedName(?int $currentId): string
    {
        $nom = trim((string) ($this->request->input()['nom'] ?? ''));

        if ($nom === '' || mb_strlen($nom) > 50) {
            json(['error' => 'Le nom de la catégorie est obligatoire (50 caractères maximum).'], 422);
        }

        $existing = Category::findByName($nom);

        if ($existing !== null && $existing['id'] !== $currentId) {
            json(['error' => "La catégorie « {$nom} » existe déjà."], 409);
        }

        return $nom;
    }
}
