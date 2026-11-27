@extends('layouts.admin')

@section('admin')
<?php $currentTool = '/admin/maintenance'; ?>
@include('partials.maintenance-tools')

<section class="grid gap-4 px-4 py-8 sm:px-8 xl:grid-cols-[1.2fr_1fr]">
    <div class="card p-6 sm:p-8">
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

        <form data-api-form action="<?= e(url('/api/admin/maintenance')) ?>" method="post" class="mt-6 space-y-5">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="enabled" value="<?= $enabled ? '0' : '1' ?>">
            <label class="block">
                <span class="label">Message affiché aux visiteurs (facultatif)</span>
                <textarea name="message" rows="3" maxlength="255" class="input" placeholder="Retour prévu vers 14 h."><?= e($message) ?></textarea>
            </label>
            <p data-form-error class="hidden rounded-lg border border-danger/30 bg-danger/10 px-3.5 py-2.5 text-sm text-danger"></p>
            <?php if ($enabled): ?>
                <button type="submit" class="btn btn-primary">Rouvrir le site</button>
            <?php else: ?>
                <button type="submit" class="btn btn-danger">Activer la maintenance</button>
            <?php endif; ?>
        </form>
    </div>

    <div class="card p-6 text-center sm:p-8">
        <span class="icon text-5xl text-accent">handyman</span>
        <h2 class="mt-3 text-xl font-semibold tracking-tight">Outils de maintenance</h2>
        <p class="mt-1 text-sm text-muted">Journal de connexion, sauvegarde des données et état du système.</p>

        <div class="mt-6 space-y-3">
            <a href="<?= e(url('/admin/maintenance/system')) ?>" class="btn btn-ghost w-full justify-between"><span class="flex items-center gap-2"><span class="icon text-lg">monitor_heart</span>Système</span><span class="font-mono text-xs text-faint">PHP, SQLite, dossiers</span></a>
            <a href="<?= e(url('/admin/maintenance/logs')) ?>" class="btn btn-ghost w-full justify-between"><span class="flex items-center gap-2"><span class="icon text-lg">receipt_long</span>Journaux</span><span class="font-mono text-xs <?= $failedLogins > 0 ? 'text-warn' : 'text-faint' ?>"><?= (int) $failedLogins ?> échec(s) de connexion / 1 h</span></a>
            <a href="<?= e(url('/admin/maintenance/backup')) ?>" class="btn btn-ghost w-full justify-between"><span class="flex items-center gap-2"><span class="icon text-lg">backup</span>Sauvegarde</span><span class="font-mono text-xs text-faint"><?= (int) $backupCount ?> sauvegarde(s)</span></a>

            <form data-api-form data-confirm="Vider storage/tmp (<?= (int) $tmpFiles ?> fichier(s)) ? La base de données et les sauvegardes ne seront pas touchées." action="<?= e(url('/api/admin/maintenance/purge')) ?>" method="post">
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <button type="submit" class="btn btn-danger w-full"><span class="icon text-lg">delete_sweep</span>Purger storage/tmp (<?= (int) $tmpFiles ?>)</button>
                <p data-form-error class="hidden mt-2 text-sm text-danger"></p>
            </form>
            <p class="text-xs text-faint">La base (<code class="font-mono">storage/database</code>, <?= e(humanSize($databaseSize)) ?>) et les sauvegardes ne sont jamais dans le dossier purgé.</p>
        </div>
    </div>
</section>
@endsection
