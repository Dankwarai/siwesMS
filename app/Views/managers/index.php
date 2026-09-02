<?php /** @var array $managers */ ?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Managers</h1>
            <p class="text-sm text-slate-500">Training managers and their assigned students.</p>
        </div>
        <?php if (can('managers.create')) { ?>
        <a href="<?= e(url('managers/create')) ?>" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Manager</a>
        <?php } ?>
    </div>

    <div class="card p-0">
        <?php if (!$managers) { ?>
        <div class="empty-state">
            <div class="stat-icon bg-slate-100 text-slate-400"><i class="fa-solid fa-chalkboard-user"></i></div>
            <p class="mt-3 font-semibold text-navy">No managers yet</p>
            <p class="text-sm text-slate-500">Add your first manager to assign students.</p>
        </div>
        <?php } else { ?>
        <div class="table-wrap rounded-t-2xl" style="--tw-ring-width:0">
            <table class="table">
                <thead><tr><th>Manager</th><th>Specialization</th><th>Department</th><th>Students</th><th>Status</th><th>Joined</th><th class="text-right">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($managers as $m) { ?>
                <tr>
                    <td>
                        <a href="<?= e(url('managers/' . $m['id'])) ?>" class="flex items-center gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand"><?= e(strtoupper(substr($m['full_name'],0,1))) ?></span>
                            <span><span class="block font-semibold text-navy"><?= e($m['full_name']) ?></span><span class="block text-xs text-slate-400"><?= e($m['manager_code']) ?></span></span>
                        </a>
                    </td>
                    <td><span class="badge bg-brand-50 text-brand"><?= e($m['specialization']) ?></span></td>
                    <td class="text-slate-600"><?= e($m['department'] ?? '—') ?></td>
                    <td><span class="font-bold text-navy"><?= (int) $m['student_count'] ?></span><span class="text-xs text-slate-400"> (<?= (int) $m['active_count'] ?> active)</span></td>
                    <td><span class="badge <?= e(status_badge($m['status'])) ?>"><?= e(ucfirst($m['status'])) ?></span></td>
                    <td class="text-slate-600"><?= e(fmt_date($m['date_joined'])) ?></td>
                    <td>
                        <div class="flex items-center justify-end gap-1">
                            <a href="<?= e(url('managers/' . $m['id'])) ?>" class="rounded-lg p-2 text-slate-500 hover:bg-brand-50 hover:text-brand" title="View"><i class="fa-solid fa-eye"></i></a>
                            <?php if (can('managers.edit')) { ?>
                            <a href="<?= e(url('managers/' . $m['id'] . '/edit')) ?>" class="rounded-lg p-2 text-slate-500 hover:bg-brand-50 hover:text-brand" title="Edit"><i class="fa-solid fa-pen"></i></a>
                            <?php } ?>
                            <?php if (can('managers.delete')) { ?>
                            <form method="POST" action="<?= e(url('managers/' . $m['id'] . '/delete')) ?>" data-confirm="Are you sure you want to delete this manager? Their students will be unassigned." class="inline">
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
        <?php } ?>
    </div>
</div>