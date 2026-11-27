@extends('layouts.admin')

@section('admin')

<section class="px-4 py-8 sm:px-8">
    <a href="<?= e(url('/admin/messages')) ?>" class="inline-flex items-center gap-1 text-sm text-muted hover:text-fg"><span class="icon text-lg">arrow_back</span>Messages</a>

    <article class="card mt-4 max-w-3xl p-6 sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight"><?= e($message['nom']) ?></h2>
                <a href="mailto:<?= e($message['email']) ?>" class="link font-mono text-sm text-muted"><?= e($message['email']) ?></a>
            </div>
            <p class="font-mono text-xs text-faint">Reçu le <?= e(date('d/m/Y à H:i', strtotime($message['date_envoi']))) ?></p>
        </div>
        <p class="mt-6 leading-relaxed whitespace-pre-line"><?= e($message['message']) ?></p>

        <div class="mt-8 flex flex-wrap gap-3 border-t border-line pt-6">
            <a href="mailto:<?= e($message['email']) ?>?subject=<?= e(rawurlencode('Votre message à L\'Atelier du Gier')) ?>" class="btn btn-primary"><span class="icon text-lg">reply</span>Répondre</a>
            <?php $deleteFlash = flash("/admin/messages/{$message['id']}/delete"); ?>
            <form data-api-form data-confirm="Supprimer définitivement ce message ?" action="<?= e(url("/api/admin/messages/{$message['id']}/delete")) ?>" method="post">
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <button type="submit" class="btn btn-danger"><span class="icon text-lg">delete</span>Supprimer</button>
                <p data-form-error class="<?= isset($deleteFlash['error']) ? '' : 'hidden ' ?>mt-2 text-sm text-danger"><?= e($deleteFlash['error'] ?? '') ?></p>
            </form>
        </div>
    </article>
</section>
@endsection
