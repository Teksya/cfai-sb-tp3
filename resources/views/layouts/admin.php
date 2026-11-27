@extends('layouts.app')

@section('content')
<div class="lg:grid lg:min-h-[calc(100vh-4rem)] lg:grid-cols-[15rem_minmax(0,1fr)]">
    <aside class="border-b border-line bg-surface lg:border-r lg:border-b-0">
        <div class="px-4 pt-6 pb-4 sm:px-6">
            <p class="flex items-center gap-2 font-mono text-xs text-faint"><span class="status-dot text-violet"></span>panel admin</p>
            <p class="mt-1 font-serif text-2xl font-semibold tracking-tight">Administration</p>
            <p class="mt-1 truncate text-xs text-muted">Connecté : <?= e($adminName) ?></p>
        </div>
        <nav aria-label="Modules du panel" class="flex gap-1 overflow-x-auto px-3 pb-4 lg:sticky lg:top-16 lg:flex-col lg:gap-5 lg:overflow-visible lg:pb-8">
            <?php foreach ($menu as $group => $items): ?>
                <div class="flex gap-1 lg:flex-col">
                    <p class="hidden px-3 pb-1 font-mono text-[0.65rem] tracking-[0.2em] text-faint uppercase lg:block"><?= e($group) ?></p>
                    <?php foreach ($items as $module => [$path, $icon, $label]): ?>
                        <a href="<?= e(url($path)) ?>" <?= $activeModule === $module ? 'aria-current="page"' : '' ?> class="flex shrink-0 items-center gap-3 rounded-lg px-3 py-2 text-sm transition-colors <?= $activeModule === $module ? 'bg-raised font-medium text-fg' : 'text-muted hover:bg-raised hover:text-fg' ?>">
                            <span class="icon text-xl <?= $activeModule === $module ? 'text-accent' : '' ?>"><?= e($icon) ?></span>
                            <?= e($label) ?>
                            <?php if ($module === 'messages' && $unreadMessages > 0): ?>
                                <span class="ml-auto rounded-full bg-accent px-1.5 font-mono text-xs text-on-accent" title="Messages non lus"><?= (int) $unreadMessages ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </nav>
    </aside>

    <div class="min-w-0">
        <header class="border-b border-line px-4 pt-8 pb-6 sm:px-8">
            <h1 class="text-3xl font-semibold tracking-tight"><?= e($title) ?></h1>
        </header>
        <?php if (isset($pageFlash['message']) || isset($pageFlash['error'])): ?>
            <div class="px-4 pt-6 sm:px-8">
                <p role="status" class="flex items-center gap-2 rounded-lg border px-4 py-3 text-sm <?= isset($pageFlash['error']) ? 'border-danger/30 bg-danger/10 text-danger' : 'border-ok/30 bg-ok/10 text-ok' ?>">
                    <span class="icon text-lg"><?= isset($pageFlash['error']) ? 'error' : 'check_circle' ?></span><?= e($pageFlash['error'] ?? $pageFlash['message']) ?>
                </p>
            </div>
        <?php endif; ?>
        @yield('admin')
    </div>
</div>
@endsection
