@extends('layouts.app')

@section('content')
<section class="px-4 py-10 sm:px-8 sm:py-14">
    <h1 class="text-4xl font-semibold tracking-tight sm:text-5xl">Mentions<br><span class="text-faint">légales.</span></h1>
    <p class="mt-4 font-mono text-xs text-faint">Mise à jour le 15/10/2026</p>
</section>

<section class="border-t border-line px-4 py-10 sm:px-8">
    <div class="max-w-3xl space-y-10">
        <div class="card border-warn/40 p-6 text-sm text-muted">
            <p class="flex items-center gap-2 font-medium text-fg"><span class="status-dot text-warn"></span>Projet pédagogique</p>
            <p class="mt-2">L'Atelier du Gier est une entreprise fictive, imaginée pour un exercice de formation. Aucune pièce n'est réellement vendue et aucune activité commerciale n'est exercée.</p>
        </div>

        <div>
            <h2 class="text-xl font-semibold tracking-tight">Éditeur du site</h2>
            <ul class="mt-3 space-y-1 leading-relaxed text-muted">
                <li>Olivier DUTOIT, étudiant en BTS SIO au CFAI.</li>
                <li>Directeur de la publication : Olivier DUTOIT.</li>
                <li>Contact : par le <a href="https://github.com/Teksya/cfai-sb-tp3" class="link">dépôt GitHub du projet</a>.</li>
            </ul>
        </div>

        <div>
            <h2 class="text-xl font-semibold tracking-tight">Hébergement</h2>
            <p class="mt-3 leading-relaxed text-muted">Le site fonctionne uniquement en local, sur le poste de développement (WampServer : Apache, PHP, base SQLite). Il n'est confié à aucun hébergeur. En cas de mise en ligne, le nom, l'adresse et le téléphone de l'hébergeur seront indiqués ici.</p>
        </div>

        <div>
            <h2 class="text-xl font-semibold tracking-tight">Services tiers</h2>
            <ul class="mt-3 list-disc space-y-1 pl-5 leading-relaxed text-muted">
                <li><strong class="font-medium text-fg">Serveur de messagerie Stalwart</strong> (auto-hébergé) : envoi des e-mails (codes de vérification, confirmations) en SMTP chiffré.</li>
                <li><strong class="font-medium text-fg">Google Fonts</strong> : polices et icônes chargées par votre navigateur depuis les serveurs de Google.</li>
            </ul>
            <p class="mt-3 leading-relaxed text-muted">Le détail des données concernées figure dans la <a href="<?= e(url('/privacy')) ?>" class="link">politique de confidentialité</a>.</p>
        </div>

        <div>
            <h2 class="text-xl font-semibold tracking-tight">Propriété intellectuelle</h2>
            <ul class="mt-3 list-disc space-y-1 pl-5 leading-relaxed text-muted">
                <li>Le code et les textes du site ont été écrits pour ce projet.</li>
                <li>Les illustrations des créations ont été dessinées pour ce projet.</li>
                <li>Polices Fraunces, Mona Sans et JetBrains Mono : licence SIL Open Font License. Icônes Material Symbols : licence Apache 2.0.</li>
            </ul>
        </div>

        <div>
            <h2 class="text-xl font-semibold tracking-tight">Contenus fictifs</h2>
            <p class="mt-3 leading-relaxed text-muted">Le nom de l'entreprise, les créations, les prix, l'adresse et les horaires sont fictifs. Voir les <a href="<?= e(url('/terms')) ?>" class="link">conditions générales</a>.</p>
        </div>
    </div>
</section>
@endsection
