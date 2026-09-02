<?php
/** @var array $pagination @var array $filters @var array $batches @var array $managers @var array $statuses @var bool $myOnly */
?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Students</h1>
            <p class="text-sm text-slate-500"><?= $myOnly ? 'Students assigned to your supervision.' : 'Manage all SIWES students.' ?></p>
        </div>
        <?php if (can('students.create')) { ?>
        <div class="flex gap-2">
            <a href="<?= e(url('students/create')) ?>" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Register Student</a>
            <?php if (can('students.bulk_assign')) { ?>
            <a href="<?= e(url('students/assign/bulk')) ?>" class="btn btn-secondary"><i class="fa-solid fa-users-gear"></i> Bulk Assign</a>
            <?php } ?>
            <?php if (can('students.create')) { ?>
            <a href="<?= e(url('students/import')) ?>" class="btn btn-secondary"><i class="fa-solid fa-file-import"></i> Import</a>
            <?php } ?>
        </div>
        <?php } ?>
    </div>

    <!-- Filters -->
    <form method="GET" action="<?= e(url('students')) ?>" class="card flex flex-col gap-3 lg:flex-row lg:items-end">
        <div class="flex-1">
            <label class="label">Search</label>
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" name="search" value="<?= e($filters['search']) ?>" placeholder="Name, ID, matric no, institution..."
                       class="input pl-10">
            </div>
        </div>
        <div>
            <label class="label">Status</label>
            <select name="status" class="input">
                <option value="">All</option>
                <?php foreach ($statuses as $s) { ?>
                <option value="<?= e($s) ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $s))) ?></option>
                <?php } ?>
            </select>
        </div>
        <div>
            <label class="label">Batch</label>
            <select name="batch_id" class="input">
                <option value="">All</option>
                <?php foreach ($batches as $b) { ?>
                <option value="<?= (int) $b['id'] ?>" <?= $filters['batch_id'] == $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
                <?php } ?>
            </select>
        </div>
        <?php if (is_admin() && can('students.assign')) { ?>
        <div>
            <label class="label">Manager</label>
            <select name="manager_id" class="input">
                <option value="">All</option>
                <?php foreach ($managers as $m) { ?>
                <option value="<?= (int) $m['id'] ?>" <?= $filters['manager_id'] == $m['id'] ? 'selected' : '' ?>><?= e($m['full_name']) ?></option>
                <?php } ?>
            </select>
        </div>
        <?php } ?>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="<?= e(url('students')) ?>" class="btn btn-secondary"><i class="fa-solid fa-rotate-left"></i> Reset</a>
    </form>

    <!-- Table -->
    <div class="card p-0">
        <?php if (!$pagination['rows']) { ?>
        <div class="empty-state">
            <div class="stat-icon bg-slate-100 text-slate-400"><i class="fa-solid fa-user-graduate"></i></div>
            <p class="mt-3 font-semibold text-navy">No students found</p>
            <p class="text-sm text-slate-500">Try adjusting your filters, or register a new student.</p>
            <?php if (can('students.create')) { ?>
            <a href="<?= e(url('students/create')) ?>" class="btn btn-primary mt-4"><i class="fa-solid fa-plus"></i> Register Student</a>
            <?php } ?>
        </div>
        <?php } else { ?>
        <div class="table-wrap rounded-t-2xl" style="--tw-ring-width:0">
            <table class="table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Institution / Course</th>
                        <th>Batch</th>
                        <?php if (!($filters['manager_id'] ?? '')) { ?><th>Manager</th><?php } ?>
                        <th>Start</th>
                        <th>Attendance</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($pagination['rows'] as $s) {
                    $attPct = ($s['attendance_days']) ? round($s['attendance_present'] / $s['attendance_days'] * 100) : 0; ?>
                    <tr>
                        <td>
                            <a href="<?= e(url('students/' . $s['id'])) ?>" class="flex items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand">
                                    <?= e(strtoupper(substr($s['first_name'],0,1) . substr($s['last_name'],0,1))) ?>
                                </span>
                                <span>
                                    <span class="block font-semibold text-navy"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></span>
                                    <span class="block text-xs text-slate-400"><?= e($s['student_id']) ?></span>
                                </span>
                            </a>
                        </td>
                        <td>
                            <span class="block text-slate-700"><?= e($s['course']) ?></span>
                            <span class="block text-xs text-slate-400"><?= e($s['institution']) ?></span>
                        </td>
                        <td class="text-slate-600"><?= e($s['batch_name'] ?? '—') ?></td>
                        <?php if (!($filters['manager_id'] ?? '')) { ?>
                        <td class="text-slate-600"><?= e($s['manager_name'] ?? '—') ?></td>
                        <?php } ?>
                        <td class="text-slate-600"><?= e(fmt_date($s['siwes_start_date'])) ?></td>
                        <td>
                            <div class="flex items-center gap-2">
                                <div class="h-1.5 w-14 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full <?= $attPct >= 75 ? 'bg-green-500' : ($attPct >= 50 ? 'bg-amber-500' : 'bg-red-500') ?>" style="width:<?= $attPct ?>%"></div>
                                </div>
                                <span class="text-xs font-semibold text-slate-500"><?= $attPct ?>%</span>
                            </div>
                        </td>
                        <td><span class="badge <?= e(status_badge($s['training_status'])) ?>"><?= e(ucwords(str_replace('_', ' ', $s['training_status']))) ?></span></td>
                        <td>
                            <div class="flex items-center justify-end gap-1">
                                <a href="<?= e(url('students/' . $s['id'])) ?>" title="View" class="rounded-lg p-2 text-slate-500 hover:bg-brand-50 hover:text-brand"><i class="fa-solid fa-eye"></i></a>
                                <?php if (can('students.edit')) { ?>
                                <a href="<?= e(url('students/' . $s['id'] . '/edit')) ?>" title="Edit" class="rounded-lg p-2 text-slate-500 hover:bg-brand-50 hover:text-brand"><i class="fa-solid fa-pen"></i></a>
                                <?php } ?>
                                <?php if (can('students.assign')) { ?>
                                <a href="<?= e(url('students/' . $s['id'] . '/assign')) ?>" title="Assign manager" class="rounded-lg p-2 text-slate-500 hover:bg-brand-50 hover:text-brand"><i class="fa-solid fa-user-plus"></i></a>
                                <?php } ?>
                                <?php if (can('students.delete')) { ?>
                                <form method="POST" action="<?= e(url('students/' . $s['id'] . '/delete')) ?>" data-confirm="Are you sure you want to delete this student?" class="inline">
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
        <?php require VIEW_PATH . '/layouts/partials/pagination.php'; ?>
        <?php } ?>
    </div>
</div>