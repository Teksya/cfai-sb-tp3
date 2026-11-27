@extends('layouts.admin')

@section('admin')

<section class="px-4 py-8 sm:px-8">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="font-mono text-xs text-faint"><?= count($articles) ?> article<?= count($articles) > 1 ? 's' : '' ?><?= $filters['categorie'] > 0 || $filters['recherche'] !== '' ? ' (filtrés)' : '' ?></p>
        </div>
        <a href="<?= e(url('/admin/articles/new')) ?>" class="btn btn-primary"><span class="icon text-lg">add</span>Nouvel article</a>
    </div>

    <form method="get" action="<?= e(url('/admin/articles')) ?>" class="mt-6 grid gap-4 rounded-xl border border-line bg-surface p-4 sm:grid-cols-[1.4fr_1fr_auto] sm:items-end">
        <label class="block">
            <span class="label">Rechercher par nom</span>
            <input type="search" name="recherche" value="<?= e($filters['recherche']) ?>" maxlength="100" class="input">
        </label>
        <label class="block">
            <span class="label">Catégorie</span>
            <select name="categorie" class="input">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= $filters['categorie'] === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="flex gap-2">
            <button type="submit" class="btn btn-primary"><span class="icon text-lg">filter_list</span>Filtrer</button>
            <a href="<?= e(url('/admin/articles')) ?>" class="btn btn-ghost">Réinitialiser</a>
        </div>
    </form>

    <?php if ($articles === []): ?>
        <div class="card mt-6 p-10 text-center text-muted">Aucun article ne correspond.</div>
    <?php else: ?>
        <div class="card mt-6 overflow-x-auto">
            <table class="w-full min-w-[44rem] text-left text-sm">
                <thead class="border-b border-line font-mono text-xs text-faint">
                    <tr>
                        <th class="px-5 py-3 font-normal">image</th>
                        <th class="px-5 py-3 font-normal">nom</th>
                        <th class="px-5 py-3 font-normal">catégorie</th>
                        <th class="px-5 py-3 text-right font-normal">prix</th>
                        <th class="px-5 py-3 font-normal">disponibilité</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <?php foreach ($articles as $article): ?>
                        <tr class="align-middle transition-colors hover:bg-raised">
                            <td class="px-5 py-3">
                                <?php if ($article['image'] !== null): ?>
                                    <img src="<?= e(asset('img/articles/' . $article['image'])) ?>" alt="" class="size-14 rounded-lg border border-line object-cover">
                                <?php else: ?>
                                    <span class="flex size-14 items-center justify-center rounded-lg border border-line bg-raised text-faint" title="Pas d'image"><span class="icon">forest</span></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3">
                                <?= e($article['nom']) ?>
                                <span class="block font-mono text-xs text-faint"><?= $article['model'] !== null ? 'modèle 3D : ' . e($article['model']) : 'sans modèle 3D' ?></span>
                            </td>
                            <td class="px-5 py-3 text-muted"><?= e($article['categorie_nom']) ?></td>
                            <td class="px-5 py-3 text-right font-mono"><?= price($article['prix']) ?></td>
                            <td class="px-5 py-3">
                                <?php $toggleFlash = flash("/admin/articles/{$article['id']}/toggle"); ?>
                                <form data-api-form action="<?= e(url("/api/admin/articles/{$article['id']}/toggle")) ?>" method="post">
                                    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                    <button type="submit" title="Changer la disponibilité" class="flex cursor-pointer items-center gap-2 rounded-full border px-3 py-1 font-mono text-xs transition-colors <?= $article['disponible'] ? 'border-ok/30 bg-ok/10 text-ok hover:bg-ok/20' : 'border-line-strong text-faint hover:bg-raised' ?>">
                                        <span class="status-dot"></span><?= $article['disponible'] ? 'disponible' : 'indisponible' ?>
                                    </button>
                                    <p data-form-error class="<?= isset($toggleFlash['error']) ? '' : 'hidden ' ?>mt-1 text-xs text-danger"><?= e($toggleFlash['error'] ?? '') ?></p>
                                </form>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    <a href="<?= e(url("/admin/articles/{$article['id']}/edit")) ?>" class="btn btn-ghost h-8 w-8 px-0" title="Modifier" aria-label="Modifier"><span class="icon text-base">edit</span></a>
                                    <?php $deleteFlash = flash("/admin/articles/{$article['id']}/delete"); ?>
                                    <form data-api-form data-confirm="Supprimer définitivement « <?= e($article['nom']) ?> » ? Cette action est irréversible." action="<?= e(url("/api/admin/articles/{$article['id']}/delete")) ?>" method="post">
                                        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                        <button type="submit" class="btn btn-danger h-8 w-8 px-0" title="Supprimer" aria-label="Supprimer"><span class="icon text-base">delete</span></button>
                                        <p data-form-error class="<?= isset($deleteFlash['error']) ? '' : 'hidden ' ?>mt-1 max-w-48 text-xs text-danger"><?= e($deleteFlash['error'] ?? '') ?></p>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
@endsection
