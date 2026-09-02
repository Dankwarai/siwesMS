<?php
/** @var array $subject @var array $divisions @var array $grouped */
function total_topics(array $grouped): int {
    $n = 0;
    foreach ($grouped as $g) { foreach ($g['modules'] as $m) { $n += count(\App\Models\Curriculum::topics((int) $m['id'])); } }
    return $n;
}
?>
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-4">
            <span class="flex h-14 w-14 items-center justify-center rounded-2xl text-white" style="background-color:<?= e($subject['color'] ?? '#027DC3') ?>"><i class="fa-solid <?= e($subject['icon'] ?? 'fa-book') ?> text-xl"></i></span>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-navy"><?= e($subject['name']) ?></h1>
                <p class="text-sm text-slate-500"><?= e($subject['code']) ?> • <?= count($divisions) ?> division(s) • <?= array_sum(array_map(fn($g) => count($g['modules']), $grouped)) ?> modules • <?= total_topics($grouped) ?> topics</p>
            </div>
        </div>
        <div class="flex gap-2">
            <?php if (can('curriculum.create')) { ?>
            <a href="<?= e(url('curriculum/' . $subject['id'] . '/modules/create')) ?>" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Add Module</a>
            <?php } ?>
            <?php if (can('curriculum.edit')) { ?>
            <a href="<?= e(url('curriculum/subjects/' . $subject['id'] . '/edit')) ?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-pen"></i> Edit</a>
            <?php } ?>
            <a href="<?= e(url('curriculum')) ?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
    </div>

    <?php if ($subject['description']) { ?>
    <p class="card text-sm text-slate-600"><i class="fa-solid fa-info-circle mr-1 text-brand"></i><?= e($subject['description']) ?></p>
    <?php } ?>

    <?php foreach ($grouped as $g) { ?>
    <div class="space-y-3">
        <?php $division = $g['division']; ?>
        <?php if ($division) { ?>
        <div class="flex items-center justify-between pt-2">
            <h2 class="flex items-center gap-2 text-base font-extrabold text-navy"><i class="fa-solid fa-layer-group text-brand"></i> <?= e($division['name']) ?></h2>
        </div>
        <?php } ?>
        <div class="grid gap-3 md:grid-cols-2">
            <?php foreach ($g['modules'] as $m) { ?>
            <div class="card p-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-bold text-navy"><?= e($m['name']) ?></h3>
                        <?php if ($m['description']) { ?>
                        <p class="mt-1 text-xs text-slate-500"><?= e($m['description']) ?></p>
                        <?php } ?>
                    </div>
                    <?php if (can('curriculum.delete')) { ?>
                    <form method="POST" action="<?= e(url('modules/' . $m['id'] . '/delete')) ?>" data-confirm="Delete this module and all its topics?" class="inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" title="Delete module"><i class="fa-solid fa-trash text-xs"></i></button>
                    </form>
                    <?php } ?>
                </div>
                <div class="mt-3 flex flex-wrap gap-1.5">
                    <?php $mtopics = \App\Models\Curriculum::topics((int) $m['id']); ?>
                    <?php if (!$mtopics) { ?>
                    <span class="text-xs text-slate-400">No topics yet</span>
                    <?php } ?>
                    <?php foreach ($mtopics as $t) { ?>
                    <span class="badge bg-slate-100 text-slate-600"><?= e($t['name']) ?></span>
                    <?php } ?>
                </div>
                <div class="mt-4">
                    <?php if (can('curriculum.create')) { ?>
                    <a href="<?= e(url('modules/' . $m['id'] . '/topics/create')) ?>" class="btn btn-secondary btn-sm !px-3 !py-1.5"><i class="fa-solid fa-plus"></i> Add Topic</a>
                    <?php } ?>
                </div>
            </div>
            <?php } ?>
        </div>
    </div>
    <?php } ?>

    <?php if (can('curriculum.create')) { ?>
    <div class="card flex items-center justify-between">
        <p class="text-sm text-slate-500">Need a <strong>division-based</strong> module? Add modules per division above.</p>
        <a href="<?= e(url('curriculum/' . $subject['id'] . '/modules/create')) ?>" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Add Module</a>
    </div>
    <?php } ?>
</div>