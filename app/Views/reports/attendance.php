<?php
/** @var array $rows @var array $filters @var array $batches */
require __DIR__ . '/partials/header.php';
?>
<form method="GET" action="<?= e(url('reports/attendance')) ?>" class="card flex flex-wrap items-end gap-3">
    <div><label class="label">Batch</label>
        <select name="batch_id" class="input">
            <option value="">All</option>
            <?php foreach ($batches as $b) { ?>
            <option value="<?= (int) $b['id'] ?>" <?= (string) $filters['batch_id'] === (string) $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
            <?php } ?>
        </select></div>
    <div><label class="label">From</label><input type="date" name="date_from" value="<?= e($filters['date_from']) ?>" class="input"></div>
    <div><label class="label">To</label><input type="date" name="date_to" value="<?= e($filters['date_to']) ?>" class="input"></div>
    <button type="submit" class="btn btn-secondary">Apply</button>
</form>

<div class="card p-0">
    <?php if (!$rows) { ?>
    <div class="empty-state"><p class="text-sm text-slate-500">No attendance records in this report.</p></div>
    <?php } else { ?>
    <div class="table-wrap rounded-t-2xl" style="--tw-ring-width:0">
        <table class="table">
            <thead><tr><th>Date</th><th>Student</th><th>Batch</th><th>Status</th><th>Time In</th><th>Time Out</th><th>Hours</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r) { ?>
            <tr>
                <td class="whitespace-nowrap text-slate-600"><?= e(fmt_date($r['attendance_date'])) ?></td>
                <td><span class="font-semibold text-navy"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></span><span class="block text-xs text-slate-400"><?= e($r['student_id']) ?></span></td>
                <td class="text-slate-600"><?= e($r['batch_name'] ?? '—') ?></td>
                <td><span class="badge <?= e(status_badge($r['status'])) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                <td class="text-slate-600"><?= e($r['time_in'] ? substr($r['time_in'],0,5) : '—') ?></td>
                <td class="text-slate-600"><?= e($r['time_out'] ? substr($r['time_out'],0,5) : '—') ?></td>
                <td class="text-slate-600"><?= $r['total_hours'] !== null ? e((string) $r['total_hours']) : '—' ?></td>
            </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
    <?php } ?>
</div>