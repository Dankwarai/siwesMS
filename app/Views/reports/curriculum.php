<?php
/** @var array $subjects */
require __DIR__ . '/partials/header.php';
?>
<div class="card p-0">
    <?php if (!$subjects) { ?>
    <div class="empty-state"><p class="text-sm text-slate-500">No subjects in the curriculum.</p></div>
    <?php } else { ?>
    <div class="table-wrap rounded-t-2xl" style="--tw-ring-width:0">
        <table class="table">
            <thead><tr><th>Subject</th><th>Code</th><th>Modules</th><th>Topics</th><th>Divisions</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($subjects as $s) { ?>
            <tr>
                <td class="font-semibold text-navy"><?= e($s['name']) ?></td>
                <td class="text-slate-600"><?= e($s['code']) ?></td>
                <td class="text-slate-600"><?= (int) $s['module_count'] ?></td>
                <td class="font-bold text-navy"><?= (int) $s['topic_count'] ?></td>
                <td class="text-slate-600"><?= $s['has_divisions'] ? 'Yes' : '—' ?></td>
                <td><span class="badge <?= $s['is_active'] ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-600' ?>"><?= $s['is_active'] ? 'Active' : 'Inactive' ?></span></td>
            </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
    <?php } ?>
</div>