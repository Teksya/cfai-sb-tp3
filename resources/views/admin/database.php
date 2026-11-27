@extends('layouts.app')

@section('content')
<?php $active = 'database'; ?>
@include('partials.admin-nav')

<?php $optimizeFlash = flash('/admin/database/optimize'); ?>
<?php $healthy = $check['integrity'] === [] && $check['foreignKeys'] === []; ?>
<section class="grid gap-4 px-4 py-8 sm:px-8 lg:grid-cols-[1.4fr_1fr]">
    <div class="card p-6 sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold tracking-tight">État de la base</h2>
                <p class="mt-1 font-mono text-xs text-faint"><?= e(str_replace('\\', '/', substr($state['path'], strlen(app()->basePath()) + 1))) ?></p>
            </div>
            <p class="text-right">
                <span class="block text-3xl font-semibold"><?= e(humanSize($state['size'])) ?></span>
                <span class="font-mono text-xs text-faint"><?= (int) $state['pageCount'] ?> pages de <?= (int) $state['pageSize'] ?> octets · <?= (int) $state['freePages'] ?> libres</span>
            </p>
        </div>

        <div class="mt-6 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line font-mono text-xs text-faint">
                    <tr>
                        <th class="py-3 pr-4 font-normal">table</th>
                        <th class="py-3 text-right font-normal">lignes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <?php foreach ($state['tables'] as $table => $rows): ?>
                        <tr>
                            <td class="py-2.5 pr-4 font-mono"><?= e($table) ?></td>
                            <td class="py-2.5 text-right font-mono text-muted"><?= (int) $rows ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="space-y-4">
        <div class="card p-6 sm:p-8">
            <div class="flex items-start justify-between gap-4">
                <h2 class="text-xl font-semibold tracking-tight">Contrôles</h2>
                <?php if ($healthy): ?>
                    <span class="flex items-center gap-2 font-mono text-xs text-ok"><span class="status-dot"></span>Aucune erreur</span>
                <?php else: ?>
                    <span class="flex items-center gap-2 font-mono text-xs text-danger"><span class="status-dot"></span>Erreurs détectées</span>
                <?php endif; ?>
            </div>

            <ul class="mt-5 space-y-3 text-sm">
                <li class="flex items-center gap-3 <?= $check['integrity'] === [] ? 'text-ok' : 'text-danger' ?>">
                    <span class="icon text-xl"><?= $check['integrity'] === [] ? 'check_circle' : 'error' ?></span>
                    Intégrité du fichier <span class="font-mono text-xs text-faint">PRAGMA integrity_check</span>
                </li>
                <li class="flex items-center gap-3 <?= $check['foreignKeys'] === [] ? 'text-ok' : 'text-danger' ?>">
                    <span class="icon text-xl"><?= $check['foreignKeys'] === [] ? 'check_circle' : 'error' ?></span>
                    Clés étrangères <span class="font-mono text-xs text-faint">PRAGMA foreign_key_check</span>
                </li>
            </ul>

            <?php if ($check['integrity'] !== []): ?>
                <div class="mt-5 rounded-lg border border-danger/30 bg-danger/10 p-4 text-sm text-danger">
                    <p class="font-medium">Problèmes d'intégrité :</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5 font-mono text-xs">
                        <?php foreach ($check['integrity'] as $problem): ?>
                            <li><?= e($problem) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($check['foreignKeys'] !== []): ?>
                <div class="mt-5 rounded-lg border border-danger/30 bg-danger/10 p-4 text-sm text-danger">
                    <p class="font-medium">Lignes qui pointent vers une ligne absente :</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5 font-mono text-xs">
                        <?php foreach ($check['foreignKeys'] as $orphan): ?>
                            <li><?= e("{$orphan['table']} n° {$orphan['rowid']} → {$orphan['parent']} introuvable") ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>

        <div class="card p-6 sm:p-8">
            <h2 class="text-xl font-semibold tracking-tight">Optimisation</h2>
            <p class="mt-1 text-sm text-muted">Compacte le fichier (VACUUM) et actualise les statistiques utilisées par SQLite pour choisir ses index (ANALYZE).</p>

            <form data-api-form action="<?= e(url('/api/admin/database/optimize')) ?>" method="post" class="mt-6 space-y-4">
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <p data-form-error class="<?= isset($optimizeFlash['error']) ? '' : 'hidden ' ?>rounded-lg border border-danger/30 bg-danger/10 px-3.5 py-2.5 text-sm text-danger"><?= e($optimizeFlash['error'] ?? '') ?></p>
                <p data-form-success class="<?= isset($optimizeFlash['message']) ? '' : 'hidden ' ?>rounded-lg border border-ok/30 bg-ok/10 px-3.5 py-2.5 text-sm text-ok"><?= e($optimizeFlash['message'] ?? '') ?></p>
                <button type="submit" class="btn btn-primary"><span class="icon text-lg">bolt</span>Optimiser la base</button>
            </form>
        </div>
    </div>
</section>
@endsection
