<?php
/** @var array $rows */
require __DIR__ . '/partials/header.php';
?>
<div class="card p-0">
    <?php if (!$rows) { ?>
    <div class="empty-state"><p class="text-sm text-slate-500">No batches in this report.</p></div>
    <?php } else { ?>
    <div class="table-wrap rounded-t-2xl" style="--tw-ring-width:0">
        <table class="table">
            <thead><tr><th>Batch</th><th>Status</th><th>Start</th><th>End</th><th>Weeks</th><th>Students</th><th>Attendance Records</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r) { ?>
            <tr>
                <td class="font-semibold text-navy"><?= e($r['name']) ?></td>
                <td><span class="badge <?= e(status_badge($r['status'])) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                <td class="text-slate-600"><?= e(fmt_date($r['start_date'])) ?></td>
                <td class="text-slate-600"><?= e(fmt_date($r['end_date'])) ?></td>
                <td class="text-slate-600"><?= (int) $r['weeks_count'] ?></td>
                <td class="font-bold text-navy"><?= (int) $r['student_count'] ?></td>
                <td class="text-slate-600"><?= (int) $r['attendance_count'] ?></td>
            </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
    <?php } ?>
</div>