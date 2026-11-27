@extends('layouts.admin')

@section('admin')

<section class="grid gap-4 px-4 py-8 sm:px-8 lg:grid-cols-[1.5fr_1fr]">
    <div class="card overflow-x-auto">
        <table class="w-full min-w-[36rem] text-left text-sm">
            <thead class="border-b border-line font-mono text-xs text-faint">
                <tr>
                    <th class="px-5 py-3 font-normal">catégorie</th>
                    <th class="px-5 py-3 text-right font-normal">articles</th>
                    <th class="px-5 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <?php foreach ($categories as $category): ?>
                    <tr class="align-top">
                        <td class="px-5 py-3">
                            <?php $renameFlash = flash("/admin/categories/{$category['id']}"); ?>
                            <form data-api-form action="<?= e(url("/api/admin/categories/{$category['id']}")) ?>" method="post" class="flex gap-2">
                                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                <input name="nom" type="text" required maxlength="50" value="<?= e($category['nom']) ?>" aria-label="Nom de la catégorie" class="input py-1.5">
                                <button type="submit" class="btn btn-ghost h-9 px-3" title="Renommer"><span class="icon text-base">edit</span></button>
                                <p data-form-error class="<?= isset($renameFlash['error']) ? '' : 'hidden ' ?>self-center text-xs text-danger"><?= e($renameFlash['error'] ?? '') ?></p>
                            </form>
                        </td>
                        <td class="px-5 py-3 text-right font-mono text-muted"><?= (int) $category['articles'] ?></td>
                        <td class="px-5 py-3">
                            <?php $deleteFlash = flash("/admin/categories/{$category['id']}/delete"); ?>
                            <form data-api-form data-confirm="Supprimer la catégorie « <?= e($category['nom']) ?> » ?" action="<?= e(url("/api/admin/categories/{$category['id']}/delete")) ?>" method="post" class="flex flex-col items-end">
                                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                <button type="submit" class="btn btn-danger h-9 px-3" <?= $category['articles'] > 0 ? 'title="Utilisée par des articles : suppression refusée"' : '' ?>><span class="icon text-base">delete</span>Supprimer</button>
                                <p data-form-error class="<?= isset($deleteFlash['error']) ? '' : 'hidden ' ?>mt-1 max-w-56 text-right text-xs text-danger"><?= e($deleteFlash['error'] ?? '') ?></p>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card self-start p-6 sm:p-8">
        <h2 class="text-xl font-semibold tracking-tight">Nouvelle catégorie</h2>
        <p class="mt-1 text-sm text-muted">Une catégorie utilisée par un article ne peut pas être supprimée.</p>
        <?php $createFlash = flash('/admin/categories'); ?>
        <form data-api-form action="<?= e(url('/api/admin/categories')) ?>" method="post" class="mt-6 space-y-4">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <label class="block">
                <span class="label">Nom</span>
                <input name="nom" type="text" required maxlength="50" class="input">
            </label>
            <p data-form-error class="<?= isset($createFlash['error']) ? '' : 'hidden ' ?>rounded-lg border border-danger/30 bg-danger/10 px-3.5 py-2.5 text-sm text-danger"><?= e($createFlash['error'] ?? '') ?></p>
            <button type="submit" class="btn btn-primary"><span class="icon text-lg">add</span>Créer</button>
        </form>
    </div>
</section>
@endsection
