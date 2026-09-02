<?php
/** @var array $rows */
require __DIR__ . '/partials/header.php';
?>
<div class="card p-0">
    <?php if (!$rows) { ?>
    <div class="empty-state"><p class="text-sm text-slate-500">No completion data yet.</p></div>
    <?php } else { ?>
    <div class="table-wrap rounded-t-2xl" style="--tw-ring-width:0">
        <table class="table">
            <thead><tr><th>Student</th><th>Institution</th><th>Course</th><th>Topics Done</th><th>Avg Progress</th><th>Avg Assessment</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r) { ?>
            <tr>
                <td><span class="font-semibold text-navy"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></span><span class="block text-xs text-slate-400"><?= e($r['student_id']) ?></span></td>
                <td class="text-slate-600"><?= e($r['institution'] ?? '—') ?></td>
                <td class="text-slate-600"><?= e($r['course'] ?? '—') ?></td>
                <td class="font-bold text-navy"><?= (int) $r['topics_done'] ?></td>
                <td class="text-slate-600"><?= $r['avg_progress_score'] !== null ? e((string) $r['avg_progress_score']) . '%' : '—' ?></td>
                <td class="text-slate-600"><?= $r['avg_assessment'] !== null ? e((string) $r['avg_assessment']) . '%' : '—' ?></td>
                <td><span class="badge <?= e(status_badge($r['training_status'])) ?>"><?= e(ucwords(str_replace('_',' ',$r['training_status']))) ?></span></td>
            </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
    <?php } ?>
</div>