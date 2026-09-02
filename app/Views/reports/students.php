<?php
/** @var array $rows @var array $filters @var array $batches @var array $statuses */
require __DIR__ . '/partials/header.php';
?>
<form method="GET" action="<?= e(url('reports/students')) ?>" class="card flex flex-wrap items-end gap-3">
    <div><label class="label">Status</label>
        <select name="status" class="input">
            <option value="">All</option>
            <?php foreach ($statuses as $st) { ?>
            <option value="<?= e($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= e(ucwords(str_replace('_',' ',$st))) ?></option>
            <?php } ?>
        </select></div>
    <div><label class="label">Batch</label>
        <select name="batch_id" class="input">
            <option value="">All</option>
            <?php foreach ($batches as $b) { ?>
            <option value="<?= (int) $b['id'] ?>" <?= (string) $filters['batch_id'] === (string) $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
            <?php } ?>
        </select></div>
    <button type="submit" class="btn btn-secondary">Apply</button>
</form>

<div class="card p-0">
    <?php if (!$rows) { ?>
    <div class="empty-state"><p class="text-sm text-slate-500">No students in this report.</p></div>
    <?php } else { ?>
    <div class="table-wrap rounded-t-2xl" style="--tw-ring-width:0">
        <table class="table">
            <thead><tr><th>Student</th><th>Institution / Course</th><th>Batch</th><th>Manager</th><th>Status</th><th>Attendance</th><th>Avg Score</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r) { ?>
            <tr>
                <td><a href="<?= e(url('students/' . $r['id'])) ?>" class="font-semibold text-navy hover:text-brand"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></a><span class="block text-xs text-slate-400"><?= e($r['student_id']) ?></span></td>
                <td class="text-slate-600"><?= e($r['institution'] ?? '—') ?><span class="block text-xs text-slate-400"><?= e($r['course'] ?? '') ?></span></td>
                <td class="text-slate-600"><?= e($r['batch_name'] ?? '—') ?></td>
                <td class="text-slate-600"><?= e($r['manager_name'] ?? '—') ?></td>
                <td><span class="badge <?= e(status_badge($r['training_status'])) ?>"><?= e(ucwords(str_replace('_',' ',$r['training_status']))) ?></span></td>
                <td class="text-slate-600"><?= (int) $r['attendance_total'] ? round((int) $r['attendance_present'] / (int) $r['attendance_total'] * 100) . '%' : '—' ?></td>
                <td class="font-bold text-navy"><?= $r['avg_score'] !== null ? e((string) $r['avg_score']) . '%' : '—' ?></td>
            </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
    <?php } ?>
</div>