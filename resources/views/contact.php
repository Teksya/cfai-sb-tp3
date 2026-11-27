@extends('layouts.app')

@section('content')
<section class="relative left-1/2 w-screen -translate-x-1/2 bg-[#1a120c] text-[#f7f1e6]">
    <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 py-14 sm:px-8 sm:py-20 lg:grid-cols-[1.1fr_1fr]">
        <div>
            <p class="font-mono text-xs uppercase tracking-[0.3em] text-[#e9b98a]">Contact · Rive-de-Gier, Loire</p>
            <h1 class="mt-4 max-w-[14ch] text-5xl font-semibold tracking-tight sm:text-6xl">Parlons de votre <span class="text-[#e9b98a]">projet.</span></h1>
            <p class="mt-5 max-w-[48ch] text-lg text-[#e3d5bf]">Une pièce vous plaît, une idée de meuble sur mesure, un buffet de famille à restaurer ? Écrivez-nous : l'ébéniste vous répond lui-même sous 48 h.</p>
            <ul class="mt-8 flex flex-wrap gap-x-8 gap-y-3 text-sm text-[#cdb99b]">
                <li class="flex items-center gap-2"><span class="icon text-lg text-[#d08b52]">schedule</span>Réponse sous 48 h</li>
                <li class="flex items-center gap-2"><span class="icon text-lg text-[#d08b52]">handyman</span>Devis gratuit</li>
                <li class="flex items-center gap-2"><span class="icon text-lg text-[#d08b52]">visibility</span>Visite de l'atelier</li>
            </ul>
        </div>
        <div data-model="chaise" data-seed="11" data-model-interactive role="img" aria-label="Modèle 3D d'une chaise en hêtre fabriquée à l'atelier" class="relative aspect-[4/3] w-full cursor-grab overflow-hidden rounded-xl border border-white/10 bg-white/5 active:cursor-grabbing">
            <span data-model-loader class="absolute inset-0 flex-col items-center justify-center gap-3 text-[#cdb99b]" aria-hidden="true">
                <span class="icon relative animate-spin text-4xl text-[#d08b52] [animation-duration:2.4s]">carpenter</span>
                <span class="relative font-mono text-xs uppercase tracking-[0.2em]">Façonnage…</span>
            </span>
            <img src="<?= e(asset('img/articles/chaise.svg')) ?>" alt="Chaise en hêtre fabriquée à l'atelier" class="absolute inset-0 h-full w-full object-cover">
        </div>
    </div>
</section>

<section class="grid gap-6 px-4 py-12 sm:px-8 lg:grid-cols-[1.5fr_1fr]">
    <div class="card p-6 sm:p-10">
        <h2 class="text-3xl font-semibold tracking-tight">Votre message</h2>
        <p class="mt-2 text-sm text-muted">Dites-nous ce que vous imaginez : la pièce, les dimensions, l'essence de bois, votre délai. Tous les champs sont obligatoires.</p>
        <div class="mt-8">
            @include('partials.contact-form')
        </div>
    </div>

    <div class="space-y-6">
        <div class="card p-6 sm:p-8">
            <h2 class="text-xl font-semibold">Comment ça se passe</h2>
            <ol class="mt-6 space-y-5">
                <li class="flex gap-4">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-accent font-mono text-sm text-on-accent">1</span>
                    <span><span class="block font-medium">Vous nous écrivez</span><span class="text-sm text-muted">Quelques lignes suffisent, une photo ou un croquis aident.</span></span>
                </li>
                <li class="flex gap-4">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-accent font-mono text-sm text-on-accent">2</span>
                    <span><span class="block font-medium">On en parle</span><span class="text-sm text-muted">Par téléphone ou à l'atelier, pour choisir le bois et les finitions.</span></span>
                </li>
                <li class="flex gap-4">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-accent font-mono text-sm text-on-accent">3</span>
                    <span><span class="block font-medium">Devis puis fabrication</span><span class="text-sm text-muted">Un devis détaillé, puis votre pièce prend forme à la main.</span></span>
                </li>
            </ol>
        </div>

        <div class="card p-6 sm:p-8">
            <h2 class="text-xl font-semibold">L'atelier</h2>
            <ul class="mt-5 space-y-4 text-sm text-muted">
                <li class="flex gap-3"><span class="icon text-xl text-accent">location_on</span><span>L'Atelier du Gier<br>Rive-de-Gier (42800), Loire</span></li>
                <li class="flex gap-3"><span class="icon text-xl text-accent">schedule</span><span>Mardi – vendredi : 9 h – 18 h<br>Samedi : 9 h – 12 h</span></li>
                <li class="flex gap-3"><span class="icon text-xl text-accent">visibility</span><span>Visite de l'atelier sur rendez-vous</span></li>
            </ul>
        </div>
    </div>
</section>
<script type="module" src="<?= e(asset('js/gallery.js')) ?>"></script>
@endsection
