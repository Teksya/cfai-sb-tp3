@extends('layouts.admin')

@section('admin')
<?php $currentTool = '/admin/maintenance/backup'; ?>
@include('partials.maintenance-tools')

<section class="grid gap-4 px-4 py-8 sm:px-8 xl:grid-cols-[1fr_1.5fr]">
    <div class="card self-start p-6 sm:p-8">
        <h2 class="text-xl font-semibold tracking-tight">Nouvelle sauvegarde</h2>
        <p class="mt-1 text-sm text-muted">Copie complète et cohérente de la base (<code class="font-mono text-fg">VACUUM INTO</code>), rangée dans <code class="font-mono text-fg">storage/backups</code> : protégée du navigateur et jamais touchée par la purge de <code class="font-mono text-fg">storage/tmp</code>.</p>
        <form data-api-form action="<?= e(url('/api/admin/maintenance/backup')) ?>" method="post" class="mt-6 space-y-4">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <p data-form-error class="hidden rounded-lg border border-danger/30 bg-danger/10 px-3.5 py-2.5 text-sm text-danger"></p>
            <button type="submit" class="btn btn-primary"><span class="icon text-lg">backup</span>Sauvegarder maintenant</button>
        </form>
        <p class="mt-6 text-xs text-faint">Restauration : arrêter le site, puis remplacer <code class="font-mono">storage/database/database.sqlite</code> par le fichier téléchargé.</p>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-[34rem] text-left text-sm">
            <thead class="border-b border-line font-mono text-xs text-faint">
                <tr>
                    <th class="px-5 py-3 font-normal">sauvegarde</th>
                    <th class="px-5 py-3 font-normal">date</th>
                    <th class="px-5 py-3 text-right font-normal">taille</th>
                    <th class="px-5 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <?php foreach ($backups as $backup): ?>
                    <tr>
                        <td class="px-5 py-3 font-mono text-xs"><?= e($backup['name']) ?></td>
                        <td class="px-5 py-3 font-mono text-xs text-muted"><?= e(date('d/m/Y H:i:s', $backup['date'])) ?></td>
                        <td class="px-5 py-3 text-right font-mono text-xs"><?= e(humanSize($backup['size'])) ?></td>
                        <td class="px-5 py-3">
                            <div class="flex justify-end gap-2">
                                <a href="<?= e(url('/admin/maintenance/backup/' . $backup['id'] . '/download')) ?>" class="btn btn-ghost h-8 px-3"><span class="icon text-base">download</span>Télécharger</a>
                                <form data-api-form data-confirm="Supprimer définitivement la sauvegarde <?= e($backup['name']) ?> ?" action="<?= e(url('/api/admin/maintenance/backup/' . $backup['id'] . '/delete')) ?>" method="post">
                                    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                    <button type="submit" class="btn btn-danger h-8 px-3"><span class="icon text-base">delete</span></button>
                                    <p data-form-error class="hidden mt-1 text-xs text-danger"></p>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($backups === []): ?>
            <p class="px-5 py-6 text-sm text-muted">Aucune sauvegarde pour l'instant.</p>
        <?php endif; ?>
    </div>
</section>
@endsection
