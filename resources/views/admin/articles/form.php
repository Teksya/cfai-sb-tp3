@extends('layouts.admin')

@section('admin')

<?php
$action = $article['id'] === null ? '/admin/articles' : "/admin/articles/{$article['id']}";
$formFlash = flash($action);
?>
<section class="px-4 py-8 sm:px-8">
    <a href="<?= e(url('/admin/articles')) ?>" class="inline-flex items-center gap-1 text-sm text-muted hover:text-fg"><span class="icon text-lg">arrow_back</span>Articles</a>

    <form data-api-form action="<?= e(url('/api' . $action)) ?>" method="post" enctype="multipart/form-data" class="card mt-6 grid max-w-3xl gap-5 p-6 sm:grid-cols-2 sm:p-8">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

        <label class="block sm:col-span-2">
            <span class="label">Nom <span class="text-danger">*</span></span>
            <input name="nom" type="text" required maxlength="100" value="<?= e($article['nom']) ?>" class="input">
        </label>

        <label class="block">
            <span class="label">Catégorie <span class="text-danger">*</span></span>
            <select name="categorie_id" required class="input">
                <option value="">Choisir…</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (int) $article['categorie_id'] === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label class="block">
            <span class="label">Prix en euros <span class="text-danger">*</span></span>
            <span class="relative block">
                <input name="prix" type="text" inputmode="decimal" required pattern="[0-9]+([.,][0-9]{1,2})?" placeholder="129,90" value="<?= $article['prix'] === '' ? '' : e(number_format((float) $article['prix'], 2, ',', '')) ?>" class="input pr-10">
                <span class="absolute top-1/2 right-3.5 -translate-y-1/2 text-faint">€</span>
            </span>
        </label>

        <label class="block sm:col-span-2">
            <span class="label">Description (facultative)</span>
            <textarea name="description" rows="4" maxlength="2000" class="input"><?= e($article['description']) ?></textarea>
        </label>

        <fieldset class="block">
            <legend class="label">Disponibilité</legend>
            <div class="flex gap-2">
                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-line-strong px-3.5 py-2.5 text-sm has-checked:border-ok has-checked:bg-ok/10">
                    <input type="radio" name="disponible" value="1" <?= $article['disponible'] ? 'checked' : '' ?> class="accent-[var(--ok)]">Oui, visible sur le site
                </label>
                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-line-strong px-3.5 py-2.5 text-sm has-checked:border-faint has-checked:bg-raised">
                    <input type="radio" name="disponible" value="0" <?= $article['disponible'] ? '' : 'checked' ?> class="accent-[var(--faint)]">Non
                </label>
            </div>
        </fieldset>

        <label class="block">
            <span class="label">Modèle 3D (facultatif)</span>
            <select name="model" class="input">
                <option value="">Aucun : l'image est affichée</option>
                <?php foreach ($models as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $article['model'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <div class="sm:col-span-2">
            <span class="label">Image (facultative : JPEG, PNG ou WebP, 2 Mo au plus)</span>
            <div class="flex flex-wrap items-center gap-4">
                <?php if ($article['image'] !== null): ?>
                    <img src="<?= e(asset('img/articles/' . $article['image'])) ?>" alt="Image actuelle" class="size-20 rounded-lg border border-line object-cover">
                <?php endif; ?>
                <input name="image" type="file" accept="image/jpeg,image/png,image/webp" class="text-sm text-muted file:mr-3 file:cursor-pointer file:rounded-lg file:border file:border-line-strong file:bg-raised file:px-3 file:py-2 file:text-fg">
                <?php if ($article['image'] !== null): ?>
                    <label class="flex items-center gap-2 text-sm text-muted"><input type="checkbox" name="supprimer_image" value="1">Retirer l'image actuelle</label>
                <?php endif; ?>
            </div>
        </div>

        <p data-form-error class="<?= isset($formFlash['error']) ? '' : 'hidden ' ?>rounded-lg border border-danger/30 bg-danger/10 px-3.5 py-2.5 text-sm text-danger sm:col-span-2"><?= e($formFlash['error'] ?? '') ?></p>

        <div class="flex gap-3 sm:col-span-2">
            <button type="submit" class="btn btn-primary"><span class="icon text-lg">save</span><?= $article['id'] === null ? 'Créer l\'article' : 'Enregistrer' ?></button>
            <a href="<?= e(url('/admin/articles')) ?>" class="btn btn-ghost">Annuler</a>
        </div>
    </form>
</section>
@endsection
