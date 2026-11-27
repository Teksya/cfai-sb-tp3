<a href="<?= e(url('/article/' . $article['id'])) ?>" class="card group flex flex-col overflow-hidden transition-colors hover:border-line-strong">
    <?php $interactive = false; ?>
    @include('partials.article-visual')
    <span class="flex flex-1 flex-col p-5">
        <span class="font-mono text-xs uppercase tracking-wide text-accent"><?= e($article['categorie_nom']) ?></span>
        <span class="mt-2 font-serif text-xl font-semibold group-hover:text-accent"><?= e($article['nom']) ?></span>
        <span class="mt-2 line-clamp-3 text-sm text-muted"><?= e($article['description']) ?></span>
        <span class="mt-auto pt-5 text-lg font-semibold"><?= price($article['prix']) ?></span>
    </span>
</a>
