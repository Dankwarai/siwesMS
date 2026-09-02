<?php /** @var array|null $manager @var array $stats @var array $students */ ?>
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">My Dashboard</h1>
            <p class="text-sm text-slate-500"><?= e($manager['full_name'] ?? 'Manager') ?> — <?= e($manager['specialization'] ?? '') ?></p>
        </div>
        <a href="<?= e(url('students')) ?>" class="btn btn-primary"><i class="fa-solid fa-eye"></i> View My Students</a>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card flex items-start gap-4">
            <div class="stat-icon bg-brand-50 text-brand"><i class="fa-solid fa-user-graduate"></i></div>
            <div><p class="text-2xl font-extrabold text-navy"><span data-counter="<?= (int) $stats['assigned'] ?>">0</span></p><p class="text-xs font-semibold text-slate-500">Assigned Students</p></div>
        </div>
        <div class="card flex items-start gap-4">
            <div class="stat-icon bg-green-50 text-green-600"><i class="fa-solid fa-user-check"></i></div>
            <div><p class="text-2xl font-extrabold text-navy"><span data-counter="<?= (int) $stats['active'] ?>">0</span></p><p class="text-xs font-semibold text-slate-500">Active</p></div>
        </div>
        <div class="card flex items-start gap-4">
            <div class="stat-icon bg-blue-100 text-brand"><i class="fa-solid fa-graduation-cap"></i></div>
            <div><p class="text-2xl font-extrabold text-navy"><span data-counter="<?= (int) $stats['completed'] ?>">0</span></p><p class="text-xs font-semibold text-slate-500">Completed</p></div>
        </div>
        <div class="card flex items-start gap-4">
            <div class="stat-icon bg-sky-100 text-brand"><i class="fa-solid fa-clipboard-check"></i></div>
            <div><p class="text-2xl font-extrabold text-navy"><span data-counter="<?= (int) $stats['attending_today'] ?>">0</span></p><p class="text-xs font-semibold text-slate-500">Attending Today</p></div>
        </div>
    </div>

    <div class="card">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="font-bold text-navy">Quick Actions</h2>
        </div>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
            <a href="<?= e(url('attendance/record')) ?>" class="rounded-2xl border border-slate-200 p-4 text-center transition hover:border-brand hover:bg-brand-50">
                <i class="fa-solid fa-clipboard-check text-xl text-brand"></i>
                <p class="mt-2 text-xs font-bold text-navy">Record Attendance</p>
            </a>
            <a href="<?= e(url('progress/record')) ?>" class="rounded-2xl border border-slate-200 p-4 text-center transition hover:border-brand hover:bg-brand-50">
                <i class="fa-solid fa-chart-line text-xl text-brand"></i>
                <p class="mt-2 text-xs font-bold text-navy">Update Progress</p>
            </a>
            <a href="<?= e(url('assessments')) ?>" class="rounded-2xl border border-slate-200 p-4 text-center transition hover:border-brand hover:bg-brand-50">
                <i class="fa-solid fa-file-pen text-xl text-brand"></i>
                <p class="mt-2 text-xs font-bold text-navy">Enter Assessment</p>
            </a>
            <a href="<?= e(url('comments/create')) ?>" class="rounded-2xl border border-slate-200 p-4 text-center transition hover:border-brand hover:bg-brand-50">
                <i class="fa-solid fa-comments text-xl text-brand"></i>
                <p class="mt-2 text-xs font-bold text-navy">Add Comment</p>
            </a>
        </div>
    </div>

    <div class="card">
        <h2 class="mb-4 font-bold text-navy">My Students</h2>
        <?php if (!$students) { ?>
        <div class="empty-state">
            <div class="stat-icon bg-slate-100 text-slate-400"><i class="fa-solid fa-users"></i></div>
            <p class="mt-3 font-semibold text-navy">No students assigned yet</p>
            <p class="text-sm text-slate-500">Students assigned to you will appear here.</p>
        </div>
        <?php } else { ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Student</th><th>Course</th><th>Batch</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($students as $s) { ?>
                    <tr>
                        <td>
                            <a href="<?= e(url('students/' . $s['id'])) ?>" class="flex items-center gap-3">
                                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand"><?= e(strtoupper(substr($s['first_name'],0,1) . substr($s['last_name'],0,1))) ?></span>
                                <span><span class="block font-semibold text-navy"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></span><span class="block text-xs text-slate-400"><?= e($s['student_id']) ?></span></span>
                            </a>
                        </td>
                        <td class="text-slate-600"><?= e($s['course']) ?></td>
                        <td class="text-slate-600"><?= e((string) ($s['batch_id'] ? 'Batch ' . $s['batch_id'] : '—')) ?></td>
                        <td><span class="badge <?= e(status_badge($s['training_status'])) ?>"><?= e(ucwords(str_replace('_',' ',$s['training_status']))) ?></span></td>
                        <td><a href="<?= e(url('students/' . $s['id'])) ?>" title="View"><i class="fa-solid fa-arrow-right text-brand"></i></a></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php } ?>
    </div>
</div>