<?php /** @var array $subjects @var array $settings */ ?>
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Curriculum Overview</h1>
            <p class="text-sm text-slate-500">Training plan across <?= count($subjects) ?> subjects • <?= (int) $settings['max_weeks'] ?>-week program</p>
        </div>
        <?php if (can('curriculum.create')) { ?>
        <a href="<?= e(url('curriculum/subjects/create')) ?>" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Subject</a>
        <?php } ?>
    </div>

    <div class="grid gap-2 sm:grid-cols-2">
        <a href="<?= e(url('curriculum/subjects')) ?>" class="card card-hover"><i class="fa-solid fa-book-open text-brand"></i><span class="text-sm font-bold text-navy">Subjects</span></a>
        <span class="card"><i class="fa-solid fa-circle-check text-green-600"></i><span class="text-sm font-bold text-navy">Passing Score <span class="text-brand"><?= (int) $settings['passing'] ?>%</span></span></span>
    </div>

    <div class="space-y-4">
        <?php if (!$subjects) { ?>
        <div class="card empty-state"><p class="text-sm text-slate-500">No subjects defined yet. Add your first subject to build the curriculum.</p></div>
        <?php } ?>
        <?php foreach ($subjects as $s) { ?>
        <div class="card p-0 overflow-hidden">
            <a href="<?= e(url('curriculum/' . $s['id'])) ?>" class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 transition hover:bg-brand-50/40">
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl text-white" style="background-color:<?= e($s['color'] ?? '#027DC3') ?>"><i class="fa-solid <?= e($s['icon'] ?? 'fa-book') ?>"></i></span>
                    <div>
                        <p class="font-bold text-navy"><?= e($s['name']) ?> <span class="text-xs font-medium text-slate-400"><?= e($s['code']) ?></span></p>
                        <p class="text-xs text-slate-500"><?= (int) $s['module_count'] ?> modules • <?= (int) $s['topic_count'] ?> topics<?= $s['has_divisions'] ? ' • has divisions' : '' ?></p>
                    </div>
                </div>
                <span class="text-brand"><i class="fa-solid fa-arrow-right"></i></span>
            </a>
        </div>
        <?php } ?>
    </div>
</div>