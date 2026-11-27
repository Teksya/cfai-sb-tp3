@extends('layouts.admin')

@section('admin')
<?php $currentTool = '/admin/maintenance/system'; ?>
@include('partials.maintenance-tools')

<section class="grid gap-4 px-4 py-8 sm:px-8 xl:grid-cols-2">
    <?php foreach ($sections as $section => $rows): ?>
        <div class="card p-6">
            <h2 class="text-lg font-semibold"><?= e($section) ?></h2>
            <dl class="mt-4 divide-y divide-line text-sm">
                <?php foreach ($rows as [$label, $value, $ok]): ?>
                    <div class="flex items-center justify-between gap-4 py-2.5">
                        <dt class="text-muted"><?= e($label) ?></dt>
                        <dd class="flex items-center gap-2 text-right font-mono text-xs <?= $ok === null ? '' : ($ok ? 'text-ok' : 'text-danger') ?>">
                            <?php if ($ok !== null): ?><span class="icon text-base"><?= $ok ? 'check_circle' : 'error' ?></span><?php endif; ?>
                            <?= e($value) ?>
                        </dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </div>
    <?php endforeach; ?>
</section>
@endsection
