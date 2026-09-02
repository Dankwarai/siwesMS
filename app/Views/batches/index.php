<?php /** @var array $batches */ ?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Training Batches</h1>
            <p class="text-sm text-slate-500">Intake groups with schedules and assigned students.</p>
        </div>
        <?php if (can('batches.create')) { ?>
        <a href="<?= e(url('batches/create')) ?>" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Create Batch</a>
        <?php } ?>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <?php if (!$batches) { ?>
        <div class="card empty-state sm:col-span-2 lg:col-span-3">
            <div class="stat-icon bg-slate-100 text-slate-400"><i class="fa-solid fa-layer-group"></i></div>
            <p class="mt-3 font-semibold text-navy">No batches yet</p>
            <p class="text-sm text-slate-500">Create your first training batch to group students.</p>
        </div>
        <?php } ?>
        <?php foreach ($batches as $b) { ?>
        <a href="<?= e(url('batches/' . $b['id'])) ?>" class="card group transition hover:-translate-y-0.5 hover:shadow-lg">
            <div class="flex items-start justify-between">
                <span class="badge <?= e(status_badge($b['status'])) ?>"><?= e(ucfirst($b['status'])) ?></span>
                <i class="fa-solid fa-arrow-right text-slate-300 transition group-hover:text-brand"></i>
            </div>
            <h3 class="mt-3 font-bold text-navy"><?= e($b['name']) ?></h3>
            <p class="mt-1 line-clamp-2 text-sm text-slate-500"><?= e($b['description'] ?? '—') ?></p>
            <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                <div><p class="font-extrabold text-brand"><?= (int) $b['student_count'] ?></p><p class="text-xs text-slate-400">Students</p></div>
                <div><p class="font-extrabold text-navy"><?= e(substr($b['start_time'] ?? '—', 0, 5)) ?> – <?= e(substr($b['end_time'] ?? '—', 0, 5)) ?></p><p class="text-xs text-slate-400">Daily hours</p></div>
                <div><p class="font-extrabold text-navy"><?= (int) $b['weeks_count'] ?> wks</p><p class="text-xs text-slate-400">Duration</p></div>
                <div><p class="font-extrabold text-navy"><?= e(ucwords($b['training_days'])) ?></p><p class="text-xs text-slate-400">Days</p></div>
            </div>
        </a>
        <?php } ?>
    </div>
</div>