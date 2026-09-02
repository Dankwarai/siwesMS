<?php /** @var array $manager @var array $students @var int $activeCount @var int $completedCount @var float $avgProgress @var float $avgScore */ ?>
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-4">
            <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-brand to-light text-2xl font-extrabold text-white"><?= e(strtoupper(substr($manager['full_name'], 0, 1))) ?></div>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-navy"><?= e($manager['full_name']) ?></h1>
                <p class="text-sm text-slate-500"><?= e($manager['manager_code']) ?> • <?= e($manager['email']) ?></p>
            </div>
        </div>
        <div class="flex gap-2">
            <?php if (can('managers.edit')) { ?>
            <a href="<?= e(url('managers/' . $manager['id'] . '/edit')) ?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-pen"></i> Edit</a>
            <?php } ?>
            <a href="<?= e(url('managers')) ?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="card text-center"><p class="text-2xl font-extrabold text-brand"><?= count($students) ?></p><p class="text-xs font-semibold text-slate-500">Assigned</p></div>
        <div class="card text-center"><p class="text-2xl font-extrabold text-green-600"><?= $activeCount ?></p><p class="text-xs font-semibold text-slate-500">Active</p></div>
        <div class="card text-center"><p class="text-2xl font-extrabold text-blue-600"><?= $completedCount ?></p><p class="text-xs font-semibold text-slate-500">Completed</p></div>
        <div class="card text-center"><p class="text-2xl font-extrabold text-navy"><?= $avgProgress ?>%</p><p class="text-xs font-semibold text-slate-500">Avg Progress</p></div>
        <div class="card text-center"><p class="text-2xl font-extrabold text-violet-600"><?= $avgScore ?>%</p><p class="text-xs font-semibold text-slate-500">Avg Score</p></div>
    </div>

    <div class="card">
        <div class="grid gap-4 sm:grid-cols-2">
            <div><p class="text-xs font-bold uppercase tracking-wide text-slate-400">Specialization</p><p class="mt-1 text-sm font-semibold text-navy"><?= e($manager['specialization'] ?? '—') ?></p></div>
            <div><p class="text-xs font-bold uppercase tracking-wide text-slate-400">Department</p><p class="mt-1 text-sm font-semibold text-navy"><?= e($manager['department'] ?? '—') ?></p></div>
            <div><p class="text-xs font-bold uppercase tracking-wide text-slate-400">Phone</p><p class="mt-1 text-sm font-semibold text-navy"><?= e($manager['phone'] ?? '—') ?></p></div>
            <div><p class="text-xs font-bold uppercase tracking-wide text-slate-400">Max Students</p><p class="mt-1 text-sm font-semibold text-navy"><?= (int) $manager['max_students'] ?></p></div>
        </div>
    </div>

    <div class="card p-0">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-navy">Assigned Students (<?= count($students) ?>)</h2></div>
        <?php if (!$students) { ?>
        <div class="empty-state"><div class="stat-icon bg-slate-100 text-slate-400"><i class="fa-solid fa-users"></i></div><p class="mt-3 font-semibold text-navy">No students assigned yet</p><p class="text-sm text-slate-500">Students assigned to this manager will appear here.</p></div>
        <?php } else { ?>
        <div class="table-wrap rounded-b-2xl" style="--tw-ring-width:0">
            <table class="table">
                <thead><tr><th>Student</th><th>Course</th><th>Batch</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($students as $s) { ?>
                <tr>
                    <td><span class="font-semibold text-navy"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></span><span class="block text-xs text-slate-400"><?= e($s['student_id']) ?></span></td>
                    <td class="text-slate-600"><?= e($s['course']) ?></td>
                    <td class="text-slate-600"><?= e($s['batch_name'] ?? '—') ?></td>
                    <td><span class="badge <?= e(status_badge($s['training_status'])) ?>"><?= e(ucwords(str_replace('_',' ',$s['training_status']))) ?></span></td>
                    <td><a href="<?= e(url('students/' . $s['id'])) ?>" class="text-brand"><i class="fa-solid fa-arrow-right"></i></a></td>
                </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php } ?>
    </div>
</div>