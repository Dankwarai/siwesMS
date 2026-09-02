<?php
/** @var array $pagination @var array $filters @var array $summary @var array $batches @var bool $isManager */
$rows = $pagination['rows'];
?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Attendance</h1>
            <p class="text-sm text-slate-500">Daily attendance records across batches.</p>
        </div>
        <?php if (can('attendance.record')) { ?>
        <a href="<?= e(url('attendance/record')) ?>" class="btn btn-primary"><i class="fa-solid fa-clipboard-check"></i> Record Attendance</a>
        <?php } ?>
    </div>

    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
        <div class="card text-center"><p class="text-2xl font-extrabold text-green-600"><?= $summary['present'] ?></p><p class="text-xs font-semibold text-slate-500">Present</p></div>
        <div class="card text-center"><p class="text-2xl font-extrabold text-amber-600"><?= $summary['late'] ?></p><p class="text-xs font-semibold text-slate-500">Late</p></div>
        <div class="card text-center"><p class="text-2xl font-extrabold text-red-600"><?= $summary['absent'] ?></p><p class="text-xs font-semibold text-slate-500">Absent</p></div>
        <div class="card text-center"><p class="text-2xl font-extrabold text-blue-600"><?= $summary['excused'] ?></p><p class="text-xs font-semibold text-slate-500">Excused</p></div>
    </div>

    <form method="GET" action="<?= e(url('attendance')) ?>" class="card flex flex-wrap items-end gap-3">
        <div><label class="label">Status</label>
        <select name="status" class="input">
            <option value="">All</option>
            <?php foreach (['present','absent','late','excused'] as $st) { ?>
            <option value="<?= e($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
            <?php } ?>
        </select></div>
        <div><label class="label">From</label><input type="date" name="date_from" value="<?= e($filters['date_from']) ?>" class="input"></div>
        <div><label class="label">To</label><input type="date" name="date_to" value="<?= e($filters['date_to']) ?>" class="input"></div>
        <?php if (!$isManager) { ?>
        <div><label class="label">Batch</label>
        <select name="batch_id" class="input">
            <option value="">All</option>
            <?php foreach ($batches as $b) { ?>
            <option value="<?= (int) $b['id'] ?>" <?= (string) $filters['batch_id'] === (string) $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
            <?php } ?>
        </select></div>
        <?php } ?>
        <div><label class="label">Search</label><input name="search" value="<?= e($filters['search']) ?>" class="input w-48" placeholder="Student name/ID"></div>
        <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="<?= e(url('attendance')) ?>" class="btn btn-secondary">Reset</a>
    </form>

    <div class="card p-0">
        <?php if (!$rows) { ?>
        <div class="empty-state"><div class="stat-icon bg-slate-100 text-slate-400"><i class="fa-solid fa-clipboard"></i></div><p class="mt-3 font-semibold text-navy">No attendance records</p><p class="text-sm text-slate-500">Records will appear here once marked.</p></div>
        <?php } else { ?>
        <div class="table-wrap rounded-t-2xl" style="--tw-ring-width:0">
            <table class="table">
                <thead><tr><th>Date</th><th>Student</th><th>Status</th><th>Time In</th><th>Time Out</th><th>Hours</th><th>Batch</th><th class="text-right">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r) { ?>
                <tr>
                    <td class="font-medium text-navy"><?= e(fmt_date($r['attendance_date'])) ?></td>
                    <td><a href="<?= e(url('students/' . $r['student_pk'])) ?>" class="font-semibold text-navy hover:text-brand"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></a><span class="block text-xs text-slate-400"><?= e($r['student_id']) ?></span></td>
                    <td><span class="badge <?= e(status_badge($r['status'])) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                    <td class="text-slate-600"><?= e($r['time_in'] ? substr($r['time_in'], 0, 5) : '—') ?></td>
                    <td class="text-slate-600"><?= e($r['time_out'] ? substr($r['time_out'], 0, 5) : '—') ?></td>
                    <td class="text-slate-600"><?= $r['total_hours'] !== null ? e((string) $r['total_hours']) : '—' ?></td>
                    <td class="text-slate-600"><?= e($r['batch_name'] ?? '—') ?></td>
                    <td>
                        <div class="flex items-center justify-end gap-1">
                            <?php if (can('attendance.edit')) { ?>
                            <a href="<?= e(url('attendance/' . $r['id'] . '/edit')) ?>" class="rounded-lg p-2 text-slate-500 hover:bg-brand-50 hover:text-brand" title="Edit"><i class="fa-solid fa-pen"></i></a>
                            <form method="POST" action="<?= e(url('attendance/' . $r['id'] . '/delete')) ?>" data-confirm="Delete this attendance record?" class="inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="rounded-lg p-2 text-slate-500 hover:bg-red-50 hover:text-red-600" title="Delete"><i class="fa-solid fa-trash"></i></button>
                            </form>
                            <?php } ?>
                        </div>
                    </td>
                </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php if (($pagination['pages'] ?? 1) > 1) { ?>
        <?php require VIEW_PATH . '/layouts/partials/pagination.php'; ?>
        <?php } ?>
        <?php } ?>
    </div>
</div>