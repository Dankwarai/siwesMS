<?php
/** @var array $rows @var array $filters @var array $subjects */
require __DIR__ . '/partials/header.php';
?>
<form method="GET" action="<?= e(url('reports/assessments')) ?>" class="card flex flex-wrap items-end gap-3">
    <div><label class="label">Subject</label>
        <select name="subject_id" class="input">
            <option value="">All</option>
            <?php foreach ($subjects as $s) { ?>
            <option value="<?= (int) $s['id'] ?>" <?= (string) $filters['subject_id'] === (string) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
            <?php } ?>
        </select></div>
    <button type="submit" class="btn btn-secondary">Apply</button>
</form>

<div class="card p-0">
    <?php if (!$rows) { ?>
    <div class="empty-state"><p class="text-sm text-slate-500">No assessments in this report.</p></div>
    <?php } else { ?>
    <div class="table-wrap rounded-t-2xl" style="--tw-ring-width:0">
        <table class="table">
            <thead><tr><th>Assessment</th><th>Type</th><th>Subject</th><th>Results</th><th>Avg %</th><th>Passed</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r) { ?>
            <tr>
                <td class="font-semibold text-navy"><?= e($r['title']) ?></td>
                <td><span class="badge bg-brand-50 text-brand"><?= e(ucwords(str_replace('_',' ',$r['assessment_type']))) ?></span></td>
                <td class="text-slate-600"><?= e($r['subject_name']) ?></td>
                <td class="text-slate-600"><?= (int) $r['result_count'] ?></td>
                <td class="font-bold text-navy"><?= $r['avg_pct'] !== null ? e((string) $r['avg_pct']) . '%' : '—' ?></td>
                <td class="text-slate-600"><?= (int) $r['pass_count'] ?></td>
                <td class="text-slate-600"><?= e(fmt_date($r['assessment_date'])) ?></td>
            </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
    <?php } ?>
</div>