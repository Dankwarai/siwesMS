<?php
/** @var array $rows @var array $summary */
require __DIR__ . '/partials/header.php';
?>
<div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
    <?php foreach ($summary as $status => $count) { ?>
    <div class="card text-center">
        <p class="text-2xl font-extrabold <?= e(status_badge($status) === 'bg-green-100 text-green-700' ? 'text-green-600' : 'text-navy') ?>"><?= (int) $count ?></p>
        <p class="text-xs font-semibold text-slate-500"><?= e(ucwords(str_replace('_',' ',$status))) ?></p>
    </div>
    <?php } ?>
</div>

<div class="card p-0">
    <?php if (!$rows) { ?>
    <div class="empty-state"><p class="text-sm text-slate-500">No progress records in this report.</p></div>
    <?php } else { ?>
    <div class="table-wrap rounded-t-2xl" style="--tw-ring-width:0">
        <table class="table">
            <thead><tr><th>Student</th><th>Subject</th><th>Module / Topic</th><th>Status</th><th>Score</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r) { ?>
            <tr>
                <td><span class="font-semibold text-navy"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></span><span class="block text-xs text-slate-400"><?= e($r['student_id']) ?></span></td>
                <td class="text-slate-600"><?= e($r['subject_name']) ?></td>
                <td class="text-slate-600"><?= e($r['module_name'] ?? '—') ?><?= $r['topic_name'] ? ' <span class="text-xs">• ' . e($r['topic_name']) . '</span>' : '' ?></td>
                <td><span class="badge <?= e(status_badge($r['progress_status'])) ?>"><?= e(ucwords(str_replace('_',' ',$r['progress_status']))) ?></span></td>
                <td class="font-bold text-navy"><?= $r['score'] !== null ? e((string) $r['score']) . '%' : '—' ?></td>
                <td class="text-slate-600"><?= e(fmt_date($r['progress_date'])) ?></td>
            </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
    <?php } ?>
</div>