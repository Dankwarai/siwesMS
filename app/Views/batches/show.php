<?php /** @var array $batch @var array $students @var array $timetable */ ?>
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-4">
            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-brand to-light text-xl font-extrabold text-white"><i class="fa-solid fa-layer-group"></i></div>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-navy"><?= e($batch['name']) ?></h1>
                <p class="text-sm text-slate-500"><?= e($batch['start_time'] ?? '') ?> – <?= e($batch['end_time'] ?? '') ?> • <?= (int) $batch['weeks_count'] ?> weeks</p>
            </div>
        </div>
        <div class="flex gap-2">
            <?php if (can('batches.edit')) { ?>
            <a href="<?= e(url('batches/' . $batch['id'] . '/edit')) ?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-pen"></i> Edit</a>
            <?php } ?>
            <a href="<?= e(url('batches')) ?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card text-center"><p class="text-2xl font-extrabold text-brand"><?= count($students) ?></p><p class="text-xs font-semibold text-slate-500">Students</p></div>
        <div class="card text-center"><p class="text-2xl font-extrabold text-navy"><?= count($timetable) ?></p><p class="text-xs font-semibold text-slate-500">Sessions</p></div>
        <div class="card text-center"><p class="text-2xl font-extrabold text-green-600"><?= (int) $batch['max_students'] ?></p><p class="text-xs font-semibold text-slate-500">Capacity</p></div>
        <div class="card text-center"><p class="text-2xl font-extrabold text-violet-600"><?= e(ucfirst($batch['status'])) ?></p><p class="text-xs font-semibold text-slate-500">Status</p></div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card p-0">
            <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-navy">Students (<?= count($students) ?>)</h2></div>
            <?php if (!$students) { ?>
            <div class="empty-state"><p class="text-sm text-slate-500">No students in this batch yet.</p></div>
            <?php } else { ?>
            <div class="table-wrap rounded-b-2xl" style="--tw-ring-width:0">
                <table class="table">
                    <thead><tr><th>Student</th><th>Manager</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($students as $s) { ?>
                    <tr>
                        <td><a href="<?= e(url('students/' . $s['id'])) ?>" class="font-semibold text-navy hover:text-brand"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></a><span class="block text-xs text-slate-400"><?= e($s['student_id']) ?></span></td>
                        <td class="text-slate-600"><?= e($s['manager_name'] ?? '—') ?></td>
                        <td><span class="badge <?= e(status_badge($s['training_status'])) ?>"><?= e(ucwords(str_replace('_',' ',$s['training_status']))) ?></span></td>
                    </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
            <?php } ?>
        </div>

        <div class="card p-0">
            <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-navy">Weekly Schedule (<?= count($timetable) ?>)</h2></div>
            <?php if (!$timetable) { ?>
            <div class="empty-state"><p class="text-sm text-slate-500">No sessions scheduled yet.</p></div>
            <?php } else { ?>
            <div class="table-wrap rounded-b-2xl" style="--tw-ring-width:0">
                <table class="table">
                    <thead><tr><th>Week</th><th>Day</th><th>Time</th><th>Subject</th></tr></thead>
                    <tbody>
                    <?php foreach (array_slice($timetable, 0, 12) as $t) { ?>
                    <tr>
                        <td><span class="badge bg-brand-50 text-brand">Week <?= (int) $t['week'] ?></span></td>
                        <td class="font-medium text-navy"><?= e($t['day']) ?></td>
                        <td class="text-slate-600"><?= e(substr($t['start_time'] ?? '', 0, 5)) ?> – <?= e(substr($t['end_time'] ?? '', 0, 5)) ?></td>
                        <td class="text-slate-600"><?= e($t['subject']) ?></td>
                    </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
            <?php } ?>
        </div>
    </div>
</div>