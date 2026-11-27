<div <?php if ($article['model'] !== null): ?>data-model="<?= e($article['model']) ?>" data-seed="<?= (int) $article['id'] ?>" <?= $interactive ? 'data-model-interactive' : '' ?> role="img" aria-label="Modèle 3D : <?= e($article['nom']) ?>"<?php endif; ?> class="relative aspect-[4/3] w-full overflow-hidden bg-raised <?= $interactive ? 'cursor-grab active:cursor-grabbing' : '' ?>">
    <span data-model-loader class="absolute inset-0 flex-col items-center justify-center gap-3 text-faint" aria-hidden="true">
        <span class="absolute inset-0 animate-[shimmer_1.6s_linear_infinite] bg-[linear-gradient(110deg,transparent_30%,var(--surface)_50%,transparent_70%)] bg-[length:200%_100%]"></span>
        <span class="icon relative animate-spin text-4xl text-accent [animation-duration:2.4s]">carpenter</span>
        <span class="relative font-mono text-xs uppercase tracking-[0.2em]">Façonnage…</span>
    </span>
    <?php if ($article['image'] !== null): ?>
        <img src="<?= e(asset('img/articles/' . $article['image'])) ?>" alt="<?= e($article['nom']) ?>" loading="lazy" class="absolute inset-0 h-full w-full object-cover">
    <?php else: ?>
        <span class="absolute inset-0 flex items-center justify-center text-faint" aria-hidden="true"><span class="icon text-5xl">forest</span></span>
    <?php endif; ?>
</div>
