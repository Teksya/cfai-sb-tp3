<?php $tools = [['/admin/maintenance', 'construction', 'Vue d\'ensemble'], ['/admin/maintenance/system', 'monitor_heart', 'Système'], ['/admin/maintenance/logs', 'receipt_long', 'Journaux'], ['/admin/maintenance/backup', 'backup', 'Sauvegarde']]; ?>
<nav aria-label="Outils de maintenance" class="flex gap-1 overflow-x-auto border-b border-line px-4 sm:px-8">
    <?php foreach ($tools as [$path, $icon, $label]): ?>
        <a href="<?= e(url($path)) ?>" class="-mb-px flex shrink-0 items-center gap-2 border-b-2 px-3 py-3 text-sm transition-colors <?= $currentTool === $path ? 'border-accent text-fg' : 'border-transparent text-muted hover:text-fg' ?>"><span class="icon text-lg"><?= e($icon) ?></span><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
