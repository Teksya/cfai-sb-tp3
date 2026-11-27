@extends('layouts.app')

@section('content')
<section class="px-4 py-10 sm:px-8 sm:py-14">
    <h1 class="text-4xl font-semibold tracking-tight sm:text-5xl">Nos créations</h1>
    <p class="mt-4 max-w-[60ch] text-muted">Meubles, luminaires et objets fabriqués à l'atelier. Chaque pièce est unique : les veines et les nœuds du bois varient d'un exemplaire à l'autre.</p>

    <form method="get" action="<?= e(route('creations')) ?>" class="mt-8 grid gap-4 rounded-xl border border-line bg-surface p-4 sm:grid-cols-2 lg:grid-cols-[1fr_1.4fr_1fr_auto] lg:items-end">
        <label class="block">
            <span class="label">Catégorie</span>
            <select name="categorie" class="input">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= $filters['categorie'] === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="block">
            <span class="label">Rechercher par nom</span>
            <input type="search" name="recherche" value="<?= e($filters['recherche']) ?>" maxlength="100" placeholder="Table, lampe, coupe…" class="input">
        </label>
        <label class="block">
            <span class="label">Trier par</span>
            <select name="tri" class="input">
                <option value="recent" <?= $filters['tri'] === 'recent' ? 'selected' : '' ?>>Les plus récentes</option>
                <option value="prix-croissant" <?= $filters['tri'] === 'prix-croissant' ? 'selected' : '' ?>>Prix croissant</option>
                <option value="prix-decroissant" <?= $filters['tri'] === 'prix-decroissant' ? 'selected' : '' ?>>Prix décroissant</option>
            </select>
        </label>
        <div class="flex gap-2">
            <button type="submit" class="btn btn-primary"><span class="icon text-lg">filter_list</span>Filtrer</button>
            <a href="<?= e(route('creations')) ?>" class="btn btn-ghost">Réinitialiser</a>
        </div>
    </form>
</section>

<section class="border-t border-line px-4 py-8 sm:px-8">
    <p class="font-mono text-xs text-faint"><?= count($articles) ?> création<?= count($articles) > 1 ? 's' : '' ?></p>
    <?php if ($articles === []): ?>
        <div class="card mt-4 p-10 text-center">
            <p class="text-muted">Aucune création ne correspond à votre recherche.</p>
            <a href="<?= e(route('creations')) ?>" class="btn btn-ghost mt-6">Voir toutes les créations</a>
        </div>
    <?php else: ?>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($articles as $article): ?>
                @include('partials.article-card')
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<script type="module" src="<?= e(asset('js/gallery.js')) ?>"></script>
@endsection
