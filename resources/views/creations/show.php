@extends('layouts.app')

@section('content')
<section class="px-4 pt-8 sm:px-8">
    <a href="<?= e(route('creations')) ?>" class="inline-flex items-center gap-1 text-sm text-muted hover:text-fg"><span class="icon text-lg">arrow_back</span>Nos créations</a>
</section>

<section class="grid gap-10 px-4 py-8 sm:px-8 lg:grid-cols-2">
    <div class="card overflow-hidden">
        <?php $interactive = true; ?>
        @include('partials.article-visual')
        <p data-js-only class="border-t border-line px-5 py-3 text-xs text-faint">Faites glisser pour tourner autour de la pièce.</p>
    </div>

    <div>
        <p class="font-mono text-xs uppercase tracking-wide text-accent"><?= e($article['categorie_nom']) ?></p>
        <h1 class="mt-3 text-4xl font-semibold tracking-tight"><?= e($article['nom']) ?></h1>
        <p class="mt-4 text-3xl font-semibold"><?= price($article['prix']) ?></p>
        <p class="mt-6 leading-relaxed whitespace-pre-line text-muted"><?= e($article['description']) ?></p>
        <ul class="mt-8 space-y-3 border-t border-line pt-6 text-sm text-muted">
            <li class="flex items-center gap-3"><span class="icon text-xl text-accent">handyman</span>Fabriqué à la main dans notre atelier de Rive-de-Gier</li>
            <li class="flex items-center gap-3"><span class="icon text-xl text-accent">straighten</span>Dimensions et essence adaptables sur demande</li>
        </ul>
        <a href="<?= e(route('contact')) ?>" class="btn btn-primary mt-8"><span class="icon text-lg">mail</span>Nous contacter pour cette pièce</a>
    </div>
</section>
<script type="module" src="<?= e(asset('js/gallery.js')) ?>"></script>
@endsection
