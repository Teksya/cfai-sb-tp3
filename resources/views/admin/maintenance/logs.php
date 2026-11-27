@extends('layouts.admin')

@section('admin')
<?php $currentTool = '/admin/maintenance/logs'; ?>
@include('partials.maintenance-tools')

<section class="grid gap-4 px-4 py-8 sm:px-8">
    <div class="card overflow-x-auto">
        <div class="px-6 pt-6">
            <h2 class="text-lg font-semibold">Journal de connexion et des actions</h2>
            <p class="mt-1 text-sm text-muted">Connexions réussies et actions sensibles (comptes, panel), les 50 plus récentes.</p>
        </div>
        <table class="mt-4 w-full min-w-[48rem] text-left text-sm">
            <thead class="border-y border-line font-mono text-xs text-faint">
                <tr>
                    <th class="px-6 py-2.5 font-normal">date</th>
                    <th class="px-6 py-2.5 font-normal">compte</th>
                    <th class="px-6 py-2.5 font-normal">action</th>
                    <th class="px-6 py-2.5 font-normal">détail</th>
                    <th class="px-6 py-2.5 font-normal">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <?php foreach ($events as $event): ?>
                    <tr>
                        <td class="px-6 py-2.5 font-mono text-xs whitespace-nowrap text-muted"><?= e(date('d/m/Y H:i:s', strtotime($event['created_at']))) ?></td>
                        <td class="px-6 py-2.5"><?= $event['user_email'] === null ? '<span class="text-faint">compte supprimé</span>' : e($event['user_email']) ?></td>
                        <td class="px-6 py-2.5 <?= $event['action'] === 'login' ? 'text-ok' : '' ?>"><?= e($labels[$event['action']] ?? $event['action']) ?></td>
                        <td class="px-6 py-2.5 text-muted"><?= e($event['details'] ?? '') ?></td>
                        <td class="px-6 py-2.5 font-mono text-xs text-faint"><?= e($event['ip_address']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($events === []): ?>
            <p class="px-6 py-6 text-sm text-muted">Aucun événement enregistré.</p>
        <?php endif; ?>
    </div>

    <div class="grid gap-4 xl:grid-cols-[1fr_1.4fr]">
        <div class="card overflow-x-auto">
            <div class="px-6 pt-6">
                <h2 class="text-lg font-semibold">Échecs de connexion</h2>
                <p class="mt-1 text-sm <?= $failuresLastHour > 0 ? 'text-warn' : 'text-muted' ?>"><?= (int) $failuresLastHour ?> sur la dernière heure. L'adresse saisie n'est gardée qu'en empreinte, jamais en clair.</p>
            </div>
            <table class="mt-4 w-full text-left text-sm">
                <thead class="border-y border-line font-mono text-xs text-faint">
                    <tr>
                        <th class="px-6 py-2.5 font-normal">date</th>
                        <th class="px-6 py-2.5 font-normal">IP</th>
                        <th class="px-6 py-2.5 font-normal">empreinte de l'adresse</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <?php foreach ($failures as $failure): ?>
                        <tr>
                            <td class="px-6 py-2.5 font-mono text-xs whitespace-nowrap text-muted"><?= e(date('d/m/Y H:i:s', strtotime($failure['created_at']))) ?></td>
                            <td class="px-6 py-2.5 font-mono text-xs"><?= e($failure['ip_address']) ?></td>
                            <td class="px-6 py-2.5 font-mono text-xs text-faint"><?= e(substr($failure['email_hash'], 0, 12)) ?>…</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($failures === []): ?>
                <p class="px-6 py-6 text-sm text-muted">Aucun échec récent.</p>
            <?php endif; ?>
        </div>

        <div class="card overflow-hidden">
            <div class="px-6 pt-6">
                <h2 class="text-lg font-semibold">Journal du site</h2>
                <p class="mt-1 font-mono text-xs text-faint"><?= e($siteLog['file'] === null ? 'aucun fichier' : "storage/logs/{$siteLog['file']}") ?> · lignes les plus récentes en haut</p>
            </div>
            <pre class="mt-4 max-h-96 overflow-auto border-t border-line bg-[#1a120c] p-4 font-mono text-xs leading-relaxed text-[#e3d5bf]"><?php foreach ($siteLog['lines'] as $line): ?><span class="<?= str_contains($line, ' ERROR ') ? 'text-[#e57373]' : '' ?>"><?= e($line) ?></span>
<?php endforeach; ?></pre>
        </div>
    </div>
</section>
@endsection
