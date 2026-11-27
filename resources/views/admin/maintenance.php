@extends('layouts.app')

@section('content')
<?php $active = 'maintenance'; ?>
@include('partials.admin-nav')

<section class="px-4 py-8 sm:px-8">
    <div class="card max-w-xl p-6 sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold tracking-tight">Mode maintenance</h2>
                <p class="mt-1 text-sm text-muted">Les visiteurs voient une page d'attente. Les administrateurs gardent l'accès au site et peuvent toujours se connecter.</p>
            </div>
            <?php if ($enabled): ?>
                <span class="flex items-center gap-2 font-mono text-xs text-warn"><span class="status-dot"></span>Actif</span>
            <?php else: ?>
                <span class="flex items-center gap-2 font-mono text-xs text-ok"><span class="status-dot"></span>Site ouvert</span>
            <?php endif; ?>
        </div>

        <?php $maintenanceFlash = flash('/admin/maintenance'); ?>
        <form data-api-form action="<?= e(url('/api/admin/maintenance')) ?>" method="post" class="mt-6 space-y-5">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="enabled" value="<?= $enabled ? '0' : '1' ?>">
            <label class="block">
                <span class="label">Message affiché aux visiteurs (facultatif)</span>
                <textarea name="message" rows="3" maxlength="255" class="input" placeholder="Retour prévu vers 14 h."><?= e($message) ?></textarea>
            </label>

            <p data-form-error class="<?= isset($maintenanceFlash['error']) ? '' : 'hidden ' ?>text-sm text-danger"><?= e($maintenanceFlash['error'] ?? '') ?></p>

            <?php if ($enabled): ?>
                <button type="submit" class="btn btn-primary">Rouvrir le site</button>
            <?php else: ?>
                <button type="submit" class="btn btn-danger">Activer la maintenance</button>
            <?php endif; ?>
        </form>
    </div>

    <?php $purgeFlash = flash('/admin/maintenance/purge'); ?>
    <div class="card mt-4 max-w-xl p-6 sm:p-8">
        <h2 class="text-xl font-semibold tracking-tight">Fichiers temporaires</h2>
        <p class="mt-1 text-sm text-muted">Vide <code class="font-mono text-fg">storage/tmp</code> (vues compilées, régénérées automatiquement). La base de données (<code class="font-mono text-fg">storage/database</code>, <?= e(humanSize($databaseSize)) ?>) n'est jamais touchée.</p>

        <form data-api-form data-confirm="Vider storage/tmp ? La base de données ne sera pas touchée." action="<?= e(url('/api/admin/maintenance/purge')) ?>" method="post" class="mt-6 space-y-4">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <p data-form-error class="<?= isset($purgeFlash['error']) ? '' : 'hidden ' ?>rounded-lg border border-danger/30 bg-danger/10 px-3.5 py-2.5 text-sm text-danger"><?= e($purgeFlash['error'] ?? '') ?></p>
            <p data-form-success class="<?= isset($purgeFlash['message']) ? '' : 'hidden ' ?>rounded-lg border border-ok/30 bg-ok/10 px-3.5 py-2.5 text-sm text-ok"><?= e($purgeFlash['message'] ?? '') ?></p>
            <button type="submit" class="btn btn-ghost"><span class="icon text-lg">delete_sweep</span>Purger storage/tmp</button>
        </form>
    </div>
</section>
@endsection
