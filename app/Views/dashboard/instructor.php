<?php /** @var array $students */ ?>
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-navy">My Dashboard</h1>
        <p class="text-sm text-slate-500">Students you support as a secondary instructor.</p>
    </div>
    <div class="card">
        <h2 class="mb-4 font-bold text-navy">Assigned Students</h2>
        <?php if (!$students) { ?>
        <div class="empty-state">
            <div class="stat-icon bg-slate-100 text-slate-400"><i class="fa-solid fa-users"></i></div>
            <p class="mt-3 font-semibold text-navy">No students assigned</p>
            <p class="text-sm text-slate-500">Students assigned to you for support will appear here.</p>
        </div>
        <?php } else { ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Student</th><th>Course</th><th>Manager</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($students as $s) { ?>
                <tr>
                    <td class="font-semibold text-navy"><?= e($s['first_name'] . ' ' . $s['last_name']) ?><span class="block text-xs font-normal text-slate-400"><?= e($s['student_id']) ?></span></td>
                    <td class="text-slate-600"><?= e($s['course']) ?></td>
                    <td class="text-slate-600"><?= e($s['manager'] ?? '—') ?></td>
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