@extends('layouts.admin')

@section('admin')
<section class="grid gap-px border-b border-line bg-line sm:grid-cols-2 xl:grid-cols-4">
    <a href="<?= e(url('/admin/articles')) ?>" class="bg-bg px-4 py-6 transition-colors hover:bg-raised sm:px-8">
        <p class="flex items-center gap-2 font-mono text-xs text-faint"><span class="status-dot text-ok"></span>articles disponibles</p>
        <p class="mt-2 text-3xl font-semibold"><?= (int) $availableArticles ?></p>
    </a>
    <a href="<?= e(url('/admin/categories')) ?>" class="bg-bg px-4 py-6 transition-colors hover:bg-raised sm:px-8">
        <p class="flex items-center gap-2 font-mono text-xs text-faint"><span class="status-dot text-violet"></span>catégories</p>
        <p class="mt-2 text-3xl font-semibold"><?= (int) $categoryCount ?></p>
    </a>
    <a href="<?= e(url('/admin/messages')) ?>" class="bg-bg px-4 py-6 transition-colors hover:bg-raised sm:px-8">
        <p class="flex items-center gap-2 font-mono text-xs text-faint"><span class="status-dot <?= $unreadMessages > 0 ? 'text-accent' : 'text-faint' ?>"></span>messages non lus</p>
        <p class="mt-2 text-3xl font-semibold <?= $unreadMessages > 0 ? 'text-accent' : '' ?>"><?= (int) $unreadMessages ?></p>
    </a>
    <a href="<?= e(url('/admin/users')) ?>" class="bg-bg px-4 py-6 transition-colors hover:bg-raised sm:px-8">
        <p class="flex items-center gap-2 font-mono text-xs text-faint"><span class="status-dot text-warn"></span>comptes</p>
        <p class="mt-2 text-3xl font-semibold"><?= (int) $userCount ?> <span class="text-sm font-normal text-faint">dont <?= (int) $adminCount ?> admin</span></p>
    </a>
</section>

<section class="flex flex-wrap gap-3 px-4 pt-8 sm:px-8">
    <a href="<?= e(url('/admin/articles/new')) ?>" class="btn btn-primary"><span class="icon text-lg">add</span>Nouvel article</a>
    <a href="<?= e(url('/admin/messages')) ?>" class="btn btn-ghost"><span class="icon text-lg">mail</span>Lire les messages</a>
    <a href="<?= e(route('creations')) ?>" class="btn btn-ghost"><span class="icon text-lg">storefront</span>Voir le site</a>
</section>

<section class="grid gap-4 px-4 py-8 sm:px-8 xl:grid-cols-2">
    <div class="card p-6">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-lg font-semibold">Messages à traiter</h2>
            <a href="<?= e(url('/admin/messages')) ?>" class="link text-sm text-muted">Tout voir</a>
        </div>
        <?php if ($latestMessages === []): ?>
            <p class="mt-6 text-sm text-muted">Aucun message pour l'instant.</p>
        <?php else: ?>
            <ul class="mt-4 divide-y divide-line">
                <?php foreach ($latestMessages as $message): ?>
                    <li>
                        <a href="<?= e(url("/admin/messages/{$message['id']}")) ?>" class="flex items-start gap-3 py-3 transition-colors hover:text-accent">
                            <span class="status-dot mt-2 <?= $message['lu'] ? 'text-line-strong' : 'text-accent' ?>" title="<?= $message['lu'] ? 'Lu' : 'Non lu' ?>"></span>
                            <span class="min-w-0 flex-1">
                                <span class="flex justify-between gap-3 text-sm <?= $message['lu'] ? 'text-muted' : 'font-medium' ?>"><?= e($message['nom']) ?><span class="font-mono text-xs font-normal text-faint"><?= e(date('d/m H:i', strtotime($message['date_envoi']))) ?></span></span>
                                <span class="block truncate text-sm text-muted"><?= e($message['message']) ?></span>
                            </span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="card p-6">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-lg font-semibold">Derniers articles</h2>
            <a href="<?= e(url('/admin/articles')) ?>" class="link text-sm text-muted">Tout voir</a>
        </div>
        <ul class="mt-4 divide-y divide-line">
            <?php foreach ($latestArticles as $article): ?>
                <li class="flex items-center gap-3 py-3 text-sm">
                    <span class="status-dot <?= $article['disponible'] ? 'text-ok' : 'text-faint' ?>" title="<?= $article['disponible'] ? 'Disponible' : 'Indisponible' ?>"></span>
                    <span class="min-w-0 flex-1 truncate"><?= e($article['nom']) ?> <span class="text-faint">· <?= e($article['categorie_nom']) ?></span></span>
                    <span class="font-mono"><?= price($article['prix']) ?></span>
                    <a href="<?= e(url("/admin/articles/{$article['id']}/edit")) ?>" class="icon text-lg text-muted hover:text-accent" title="Modifier">edit</a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="card p-6 xl:col-span-2">
        <h2 class="text-lg font-semibold">État du système</h2>
        <div class="mt-4 grid gap-3 sm:grid-cols-3">
            <a href="<?= e(url('/admin/emails')) ?>" class="flex items-center gap-3 rounded-lg border border-line p-4 transition-colors hover:bg-raised">
                <span class="icon text-2xl <?= $mailTransport === 'log' ? 'text-warn' : 'text-ok' ?>">outgoing_mail</span>
                <span class="text-sm"><span class="block font-medium">E-mails</span><span class="text-muted"><?= $mailTransport === 'log' ? 'aucun serveur SMTP réglé' : 'envoi par SMTP (Stalwart)' ?></span></span>
            </a>
            <a href="<?= e(url('/admin/maintenance')) ?>" class="flex items-center gap-3 rounded-lg border border-line p-4 transition-colors hover:bg-raised">
                <span class="icon text-2xl <?= $maintenance ? 'text-warn' : 'text-ok' ?>">construction</span>
                <span class="text-sm"><span class="block font-medium">Site</span><span class="text-muted"><?= $maintenance ? 'en maintenance' : 'ouvert aux visiteurs' ?></span></span>
            </a>
            <a href="<?= e(url('/admin/database')) ?>" class="flex items-center gap-3 rounded-lg border border-line p-4 transition-colors hover:bg-raised">
                <span class="icon text-2xl <?= $databaseHealthy ? 'text-ok' : 'text-danger' ?>">database</span>
                <span class="text-sm"><span class="block font-medium">Base SQLite · <?= e(humanSize($databaseSize)) ?></span><span class="<?= $databaseHealthy ? 'text-muted' : 'text-danger' ?>"><?= $databaseHealthy ? 'aucune erreur détectée' : 'erreurs détectées' ?></span></span>
            </a>
        </div>
    </div>
</section>
@endsection
