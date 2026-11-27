@extends('layouts.admin')

@section('admin')

<section class="px-4 py-8 sm:px-8">
    <p class="font-mono text-xs text-faint"><?= count($messages) ?> message<?= count($messages) > 1 ? 's' : '' ?> · <span class="<?= $unread > 0 ? 'text-accent' : '' ?>"><?= (int) $unread ?> non lu<?= $unread > 1 ? 's' : '' ?></span></p>

    <?php if ($messages === []): ?>
        <div class="card mt-6 p-10 text-center text-muted">Aucun message pour l'instant.</div>
    <?php else: ?>
        <div class="card mt-6 overflow-x-auto">
            <table class="w-full min-w-[52rem] text-left text-sm">
                <thead class="border-b border-line font-mono text-xs text-faint">
                    <tr>
                        <th class="px-5 py-3 font-normal"></th>
                        <th class="px-5 py-3 font-normal">nom</th>
                        <th class="px-5 py-3 font-normal">e-mail</th>
                        <th class="px-5 py-3 font-normal">extrait</th>
                        <th class="px-5 py-3 font-normal">date</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <?php foreach ($messages as $message): ?>
                        <tr class="transition-colors hover:bg-raised <?= $message['lu'] ? 'text-muted' : 'font-medium' ?>">
                            <td class="py-3 pl-5"><span class="status-dot <?= $message['lu'] ? 'text-line-strong' : 'text-accent' ?>" title="<?= $message['lu'] ? 'Lu' : 'Non lu' ?>"></span></td>
                            <td class="px-5 py-3"><a href="<?= e(url("/admin/messages/{$message['id']}")) ?>" class="hover:text-accent"><?= e($message['nom']) ?></a></td>
                            <td class="px-5 py-3 font-mono text-xs"><?= e($message['email']) ?></td>
                            <td class="max-w-sm truncate px-5 py-3"><a href="<?= e(url("/admin/messages/{$message['id']}")) ?>" class="hover:text-accent"><?= e(mb_strimwidth($message['message'], 0, 80, '…')) ?></a></td>
                            <td class="px-5 py-3 font-mono text-xs whitespace-nowrap"><?= e(date('d/m/Y H:i', strtotime($message['date_envoi']))) ?></td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    <a href="<?= e(url("/admin/messages/{$message['id']}")) ?>" class="btn btn-ghost h-8 px-3"><span class="icon text-base">mail</span>Lire</a>
                                    <?php $deleteFlash = flash("/admin/messages/{$message['id']}/delete"); ?>
                                    <form data-api-form data-confirm="Supprimer définitivement le message de <?= e($message['nom']) ?> ?" action="<?= e(url("/api/admin/messages/{$message['id']}/delete")) ?>" method="post">
                                        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                        <button type="submit" class="btn btn-danger h-8 px-3"><span class="icon text-base">delete</span>Supprimer</button>
                                        <p data-form-error class="<?= isset($deleteFlash['error']) ? '' : 'hidden ' ?>mt-1 text-xs text-danger"><?= e($deleteFlash['error'] ?? '') ?></p>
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
