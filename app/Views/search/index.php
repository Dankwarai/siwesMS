<?php /** @var string $q @var array $results */ ?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Search</h1>
            <p class="text-sm text-slate-500">Find students, managers and subjects.</p>
        </div>
    </div>

    <form method="GET" action="<?= e(url('search')) ?>" class="card">
        <div class="flex gap-2">
            <div class="relative flex-1">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input name="q" value="<?= e($q) ?>" autofocus class="input pl-9" placeholder="Search by name, ID, course, code...">
            </div>
            <button type="submit" class="btn btn-primary">Search</button>
        </div>
    </form>

    <?php if ($q !== '') { ?>
    <div class="space-y-5">
        <?php if (!$results) { ?>
        <div class="card empty-state"><p class="text-sm text-slate-500">No results found for "<strong><?= e($q) ?></strong>".</p></div>
        <?php } ?>

        <?php if (!empty($results['students'])) { ?>
        <div class="card p-0">
            <div class="border-b border-slate-100 px-5 py-3 font-bold text-navy"><i class="fa-solid fa-user-graduate mr-2 text-brand"></i>Students</div>
            <div class="divide-y divide-slate-100">
                <?php foreach ($results['students'] as $s) { ?>
                <a href="<?= e(url('students/' . $s['id'])) ?>" class="flex items-center justify-between px-5 py-3 transition hover:bg-brand-50/40">
                    <span class="font-semibold text-navy"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></span>
                    <span class="flex items-center gap-3 text-xs text-slate-400"><?= e($s['student_id']) ?><span class="badge <?= e(status_badge($s['training_status'])) ?>"><?= e(ucwords(str_replace('_',' ',$s['training_status']))) ?></span></span>
                </a>
                <?php } ?>
            </div>
        </div>
        <?php } ?>

        <?php if (!empty($results['managers'])) { ?>
        <div class="card p-0">
            <div class="border-b border-slate-100 px-5 py-3 font-bold text-navy"><i class="fa-solid fa-chalkboard-user mr-2 text-brand"></i>Managers</div>
            <div class="divide-y divide-slate-100">
                <?php foreach ($results['managers'] as $m) { ?>
                <a href="<?= e(url('managers/' . $m['id'])) ?>" class="flex items-center justify-between px-5 py-3 transition hover:bg-brand-50/40">
                    <span class="font-semibold text-navy"><?= e($m['full_name']) ?></span>
                    <span class="text-xs text-slate-400"><?= e($m['manager_code']) ?></span>
                </a>
                <?php } ?>
            </div>
        </div>
        <?php } ?>

        <?php if (!empty($results['subjects'])) { ?>
        <div class="card p-0">
            <div class="border-b border-slate-100 px-5 py-3 font-bold text-navy"><i class="fa-solid fa-book mr-2 text-brand"></i>Subjects</div>
            <div class="divide-y divide-slate-100">
                <?php foreach ($results['subjects'] as $s) { ?>
                <a href="<?= e(url('curriculum/' . $s['id'])) ?>" class="flex items-center justify-between px-5 py-3 transition hover:bg-brand-50/40">
                    <span class="font-semibold text-navy"><?= e($s['name']) ?></span>
                    <span class="text-xs text-slate-400"><?= e($s['code']) ?></span>
                </a>
                <?php } ?>
            </div>
        </div>
        <?php } ?>
    </div>
    <?php } ?>
</div>