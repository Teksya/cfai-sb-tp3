@extends('layouts.app')

@section('content')
<section class="px-4 py-10 sm:px-8 sm:py-14">
    <h1 class="text-4xl font-semibold tracking-tight sm:text-5xl">Conditions<br><span class="text-faint">générales d'utilisation et de vente.</span></h1>
    <p class="mt-4 font-mono text-xs text-faint">Mise à jour le 27/11/2026</p>
</section>

<section class="border-t border-line px-4 py-10 sm:px-8">
    <div class="max-w-3xl space-y-10">
        <div class="card border-warn/40 p-6 text-sm text-muted">
            <p class="flex items-center gap-2 font-medium text-fg"><span class="status-dot text-warn"></span>Entreprise fictive</p>
            <p class="mt-2">L'Atelier du Gier est un projet pédagogique. Les créations présentées ne sont pas réellement vendues, aucun paiement n'est demandé ni encaissé.</p>
        </div>

        <div>
            <h2 class="text-xl font-semibold tracking-tight">1. Objet</h2>
            <p class="mt-3 leading-relaxed text-muted">Ces conditions encadrent l'utilisation du site vitrine de L'Atelier du Gier : consultation des créations, formulaire de contact et espace membre. Utiliser le site vaut acceptation de ces conditions.</p>
        </div>

        <div>
            <h2 class="text-xl font-semibold tracking-tight">2. Créations et prix</h2>
            <ul class="mt-3 list-disc space-y-1 pl-5 leading-relaxed text-muted">
                <li>Les prix sont indiqués en euros, toutes taxes comprises, hors livraison.</li>
                <li>Chaque pièce est fabriquée à la main : les veines, la teinte et les nœuds du bois varient d'un exemplaire à l'autre.</li>
                <li>Le site ne permet pas de commander en ligne : une commande ou un devis sur mesure se fait après échange par le formulaire de contact.</li>
            </ul>
        </div>

        <div>
            <h2 class="text-xl font-semibold tracking-tight">3. Formulaire de contact</h2>
            <p class="mt-3 leading-relaxed text-muted">Les messages envoyés par le formulaire sont enregistrés pour pouvoir vous répondre. Le détail figure dans la <a href="<?= e(route('privacy')) ?>" class="link">politique de confidentialité</a>.</p>
        </div>

        <div>
            <h2 class="text-xl font-semibold tracking-tight">4. Compte</h2>
            <ul class="mt-3 list-disc space-y-1 pl-5 leading-relaxed text-muted">
                <li>L'inscription demande un nom, une adresse e-mail et un mot de passe d'au moins 8 caractères.</li>
                <li>L'adresse e-mail est confirmée par un code à 6 chiffres, valable 10 minutes.</li>
                <li>La double authentification par e-mail peut être activée depuis le profil.</li>
                <li>Vous êtes responsable de la confidentialité de votre mot de passe.</li>
            </ul>
        </div>

        <div>
            <h2 class="text-xl font-semibold tracking-tight">5. Droit applicable</h2>
            <p class="mt-3 leading-relaxed text-muted">Ces conditions sont soumises au droit français.</p>
        </div>
    </div>
</section>
@endsection
