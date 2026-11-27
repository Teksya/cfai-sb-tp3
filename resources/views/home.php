@extends('layouts.app')

@section('content')
<?php $tourUnits = 4 + count($showcase) + 1; ?>
<section data-workshop data-units="<?= $tourUnits ?>" data-js-only aria-label="Visite de l'atelier : de la planche à la table, puis nos créations" class="relative left-1/2 h-[1200vh] w-screen -translate-x-1/2">
    <div class="sticky top-0 h-screen overflow-hidden bg-[#1a120c]">
        <canvas class="absolute inset-0 h-full w-full opacity-0 transition-opacity duration-1000" aria-hidden="true"></canvas>
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/70 via-black/10 to-black/40"></div>

        <div data-step="-1:0.48" class="pointer-events-none absolute inset-x-0 bottom-20 px-6 sm:bottom-24 sm:px-16">
            <p class="font-mono text-xs uppercase tracking-[0.3em] text-[#e9b98a]">Ébénisterie · Rive-de-Gier, Loire</p>
            <h2 class="mt-4 max-w-[14ch] text-5xl font-semibold tracking-tight text-[#f7f1e6] sm:text-7xl">Le bois du Pilat, <span class="text-[#e9b98a]">façonné à la main.</span></h2>
            <p class="mt-4 max-w-[52ch] text-lg text-[#e3d5bf]">Dans notre atelier de la vallée du Gier, nous dessinons et fabriquons des meubles, des luminaires et des objets en bois massif, pièce par pièce, comme on le fait dans la Loire depuis des générations.</p>
            <div class="pointer-events-auto mt-8 flex flex-wrap gap-3">
                <a href="<?= e(route('creations')) ?>" class="btn bg-[#d08b52] text-[#1c140e] hover:bg-[#e09c63]">Voir nos créations</a>
                <a href="<?= e(route('contact')) ?>" class="btn border border-white/30 text-[#f7f1e6] hover:bg-white/10">Parler de votre projet</a>
            </div>
            <button type="button" data-play class="pointer-events-auto mt-10 flex cursor-pointer items-center gap-2 font-mono text-xs uppercase tracking-[0.25em] text-[#cdb99b] transition-colors hover:text-[#f7f1e6]"><span class="icon animate-bounce text-lg">south</span>Faites défiler</button>
        </div>
        <div data-step="0.48:1.68" class="pointer-events-none absolute inset-x-0 bottom-20 px-6 opacity-0 sm:bottom-24 sm:px-16">
            <p class="font-mono text-xs uppercase tracking-[0.3em] text-[#e9b98a]">01 · Raboter — Des bois d'ici</p>
            <h2 class="mt-4 max-w-[16ch] text-5xl font-semibold tracking-tight text-[#f7f1e6] sm:text-7xl">Le rabot révèle le fil du bois.</h2>
            <p class="mt-4 max-w-[52ch] text-lg text-[#e3d5bf]">Nos essences viennent des forêts du Pilat et du Forez, achetées à des scieries locales qui replantent ce qu'elles coupent.</p>
        </div>
        <div data-step="1.68:2.88" class="pointer-events-none absolute inset-x-0 bottom-20 px-6 opacity-0 sm:bottom-24 sm:px-16">
            <p class="font-mono text-xs uppercase tracking-[0.3em] text-[#e9b98a]">02 · Assembler — Fait main, assemblé pour durer</p>
            <h2 class="mt-4 max-w-[16ch] text-5xl font-semibold tracking-tight text-[#f7f1e6] sm:text-7xl">Tenons et mortaises, sans une vis.</h2>
            <p class="mt-4 max-w-[52ch] text-lg text-[#e3d5bf]">Tenons, mortaises et queues-d'aronde : des assemblages traditionnels, sans vis apparente, pour des meubles qui se transmettent.</p>
        </div>
        <div data-step="2.88:3.95" class="pointer-events-none absolute inset-x-0 bottom-20 px-6 opacity-0 sm:bottom-24 sm:px-16">
            <p class="font-mono text-xs uppercase tracking-[0.3em] text-[#e9b98a]">03 · Huiler — Sur mesure et restauration</p>
            <h2 class="mt-4 max-w-[16ch] text-5xl font-semibold tracking-tight text-[#f7f1e6] sm:text-7xl">Une pièce faite pour durer.</h2>
            <p class="mt-4 max-w-[52ch] text-lg text-[#e3d5bf]">Une dimension particulière, une essence préférée, un meuble de famille à remettre en état ? Nous adaptons chaque pièce à votre intérieur. Continuez : nos créations vous attendent.</p>
        </div>

        <?php foreach ($showcase as $index => $article): ?>
            <div data-step="<?= 4 + $index + 0.12 ?>:<?= 5 + $index - 0.08 ?>" data-showcase="<?= e($article['model'] ?? '') ?>" data-seed="<?= (int) $article['id'] ?>" class="pointer-events-none absolute inset-x-0 bottom-20 px-6 opacity-0 sm:bottom-24 sm:px-16">
                <p class="font-mono text-xs uppercase tracking-[0.3em] text-[#e9b98a]"><?= e($article['categorie_nom']) ?> · <?= $index + 1 ?> / <?= count($showcase) ?></p>
                <h2 class="mt-4 max-w-[18ch] text-5xl font-semibold tracking-tight text-[#f7f1e6] sm:text-6xl"><?= e($article['nom']) ?></h2>
                <p class="mt-3 text-2xl font-semibold text-[#f7f1e6]"><?= price($article['prix']) ?></p>
                <p class="mt-3 line-clamp-2 max-w-[52ch] text-[#e3d5bf]"><?= e($article['description']) ?></p>
                <a href="<?= e(url('/article/' . $article['id'])) ?>" class="btn pointer-events-auto mt-6 border border-white/30 text-[#f7f1e6] hover:bg-white/10">Voir la fiche<span class="icon text-lg">arrow_forward</span></a>
            </div>
        <?php endforeach; ?>

        <div data-step="<?= $tourUnits - 1 + 0.1 ?>:<?= $tourUnits + 1 ?>" class="pointer-events-none absolute inset-x-0 bottom-20 px-6 opacity-0 sm:bottom-24 sm:px-16">
            <p class="font-mono text-xs uppercase tracking-[0.3em] text-[#e9b98a]">Sur mesure</p>
            <h2 class="mt-4 max-w-[16ch] text-5xl font-semibold tracking-tight text-[#f7f1e6] sm:text-7xl">Et la vôtre ?</h2>
            <p class="mt-4 max-w-[46ch] text-lg text-[#e3d5bf]">Une dimension, une essence, un meuble de famille à restaurer : parlons-en.</p>
            <div class="pointer-events-auto mt-8 flex flex-wrap gap-3">
                <a href="<?= e(route('creations')) ?>" class="btn bg-[#d08b52] text-[#1c140e] hover:bg-[#e09c63]">Filtrer nos créations</a>
                <a href="<?= e(route('contact')) ?>" class="btn border border-white/30 text-[#f7f1e6] hover:bg-white/10">Parler de votre projet</a>
            </div>
        </div>

        <div data-fade class="pointer-events-none absolute inset-0 bg-bg opacity-0"></div>
        <div data-tour-loader class="absolute inset-0 z-20 flex flex-col items-center justify-center gap-6 bg-[#1a120c] text-[#f7f1e6] transition-opacity duration-700" role="status">
            <span class="icon animate-spin text-5xl text-[#d08b52] [animation-duration:2.4s]">carpenter</span>
            <p class="font-serif text-3xl font-semibold">L'Atelier du Gier</p>
            <div class="h-0.5 w-56 overflow-hidden rounded-full bg-white/10">
                <div data-tour-loader-bar class="h-full origin-left scale-x-0 bg-[#d08b52] transition-transform duration-300"></div>
            </div>
            <p class="font-mono text-xs uppercase tracking-[0.25em] text-[#cdb99b]">Préparation de l'atelier…</p>
        </div>
        <div class="absolute inset-x-0 bottom-0 h-0.5 bg-white/10">
            <div data-progress class="h-full origin-left scale-x-0 bg-[#d08b52]"></div>
        </div>
    </div>
</section>
<script type="module" src="<?= e(asset('js/workshop.js')) ?>"></script>
<script type="module" src="<?= e(asset('js/gallery.js')) ?>"></script>

<?php /* Présentation et valeurs : affichées dans la visite 3D ; ces sections ne servent que sans JavaScript, sans WebGL ou avec « réduire les animations ». */ ?>
<section data-tour-fallback class="grid gap-10 px-4 pt-14 pb-12 sm:px-8 sm:pt-20 lg:grid-cols-[1.2fr_1fr] lg:items-center">
    <div>
        <p class="flex items-center gap-2 font-mono text-xs uppercase tracking-wide text-accent"><span class="status-dot"></span>Ébénisterie · Rive-de-Gier, Loire</p>
        <h1 class="mt-5 animate-[fade-up_0.6s_ease-out] text-4xl font-semibold tracking-tight sm:text-6xl">
            Le bois du Pilat,<br><span class="text-accent">façonné à la main.</span>
        </h1>
        <p class="mt-6 max-w-[52ch] text-lg text-muted">Dans notre atelier de la vallée du Gier, nous dessinons et fabriquons des meubles, des luminaires et des objets en bois massif, pièce par pièce, comme on le fait dans la Loire depuis des générations.</p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="<?= e(route('creations')) ?>" class="btn btn-primary">Voir nos créations</a>
            <a href="<?= e(route('contact')) ?>" class="btn btn-ghost">Parler de votre projet</a>
        </div>
    </div>
    <div class="card overflow-hidden">
        <div data-model="table" data-seed="42" data-model-interactive role="img" aria-label="Modèle 3D d'une table basse en noyer" class="relative aspect-[4/3] w-full cursor-grab overflow-hidden bg-raised active:cursor-grabbing">
            <span data-model-loader class="absolute inset-0 flex-col items-center justify-center gap-3 text-faint" aria-hidden="true">
                <span class="absolute inset-0 animate-[shimmer_1.6s_linear_infinite] bg-[linear-gradient(110deg,transparent_30%,var(--surface)_50%,transparent_70%)] bg-[length:200%_100%]"></span>
                <span class="icon relative animate-spin text-4xl text-accent [animation-duration:2.4s]">carpenter</span>
                <span class="relative font-mono text-xs uppercase tracking-[0.2em]">Façonnage…</span>
            </span>
            <img src="<?= e(asset('img/articles/table.svg')) ?>" alt="Table basse en noyer fabriquée à l'atelier" class="absolute inset-0 h-full w-full object-cover">
        </div>
        <p class="border-t border-line px-5 py-3 text-sm text-muted">Chêne, hêtre, noyer et châtaignier : des essences de la région, séchées lentement.</p>
    </div>
</section>

<section data-tour-fallback class="border-t border-line px-4 py-14 sm:px-8">
    <h2 class="text-3xl font-semibold tracking-tight">Notre façon de travailler</h2>
    <div class="mt-8 grid gap-4 md:grid-cols-3">
        <div data-reveal class="card p-6">
            <span class="icon text-3xl text-accent">forest</span>
            <h3 class="mt-4 text-xl font-semibold">Des bois d'ici</h3>
            <p class="mt-2 text-sm text-muted">Nos essences viennent des forêts du Pilat et du Forez, achetées à des scieries locales qui replantent ce qu'elles coupent.</p>
        </div>
        <div data-reveal class="card p-6">
            <span class="icon text-3xl text-accent">handyman</span>
            <h3 class="mt-4 text-xl font-semibold">Fait main, assemblé pour durer</h3>
            <p class="mt-2 text-sm text-muted">Tenons, mortaises et queues-d'aronde : des assemblages traditionnels, sans vis apparente, pour des meubles qui se transmettent.</p>
        </div>
        <div data-reveal class="card p-6">
            <span class="icon text-3xl text-accent">straighten</span>
            <h3 class="mt-4 text-xl font-semibold">Sur mesure et restauration</h3>
            <p class="mt-2 text-sm text-muted">Une dimension particulière, une essence préférée, un meuble de famille à remettre en état ? Nous adaptons chaque pièce à votre intérieur.</p>
        </div>
    </div>
</section>

<section class="border-t border-line px-4 py-14 sm:px-8">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h2 class="text-3xl font-semibold tracking-tight">Nos dernières créations</h2>
        <a href="<?= e(route('creations')) ?>" class="link text-sm text-muted">Toutes nos créations</a>
    </div>
    <?php if ($latestArticles === []): ?>
        <p class="mt-8 text-muted">De nouvelles pièces sortent bientôt de l'atelier.</p>
    <?php else: ?>
        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($latestArticles as $article): ?>
                @include('partials.article-card')
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="grid gap-8 border-t border-line px-4 py-14 sm:px-8 lg:grid-cols-[1fr_1.4fr]">
    <div>
        <h2 class="text-3xl font-semibold tracking-tight">Une question, un projet ?</h2>
        <p class="mt-4 text-muted">Laissez-nous un message, nous vous répondons sous 48 h. Vous pouvez aussi passer à l'atelier : nous aimons montrer les pièces en cours.</p>
        <ul class="mt-6 space-y-3 text-sm text-muted">
            <li class="flex items-center gap-3"><span class="icon text-xl text-accent">location_on</span>Rive-de-Gier (42800), vallée du Gier</li>
            <li class="flex items-center gap-3"><span class="icon text-xl text-accent">schedule</span>Mardi – vendredi 9 h – 18 h, samedi 9 h – 12 h</li>
        </ul>
    </div>
    <div class="card p-6 sm:p-8">
        @include('partials.contact-form')
    </div>
</section>
@endsection
