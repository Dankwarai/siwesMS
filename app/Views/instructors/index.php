<?php /** @var array $instructors */ ?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Instructors</h1>
            <p class="text-sm text-slate-500">Subject instructors and their assigned students.</p>
        </div>
        <?php if (can('instructors.create')) { ?>
        <a href="<?= e(url('instructors/create')) ?>" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Instructor</a>
        <?php } ?>
    </div>

    <div class="card p-0">
        <?php if (!$instructors) { ?>
        <div class="empty-state">
            <div class="stat-icon bg-slate-100 text-slate-400"><i class="fa-solid fa-user-tie"></i></div>
            <p class="mt-3 font-semibold text-navy">No instructors yet</p>
            <p class="text-sm text-slate-500">Add your first instructor to assign students.</p>
        </div>
        <?php } else { ?>
        <div class="table-wrap rounded-t-2xl" style="--tw-ring-width:0">
            <table class="table">
                <thead><tr><th>Instructor</th><th>Specialization</th><th>Students</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($instructors as $i) { ?>
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand"><?= e(strtoupper(substr($i['full_name'],0,1))) ?></span>
                            <span><span class="block font-semibold text-navy"><?= e($i['full_name']) ?></span><span class="block text-xs text-slate-400"><?= e($i['instructor_code']) ?></span></span>
                        </div>
                    </td>
                    <td><span class="badge bg-brand-50 text-brand"><?= e($i['specialization']) ?></span></td>
                    <td><span class="font-bold text-navy"><?= (int) $i['student_count'] ?></span></td>
                    <td><span class="badge <?= e(status_badge($i['status'])) ?>"><?= e(ucfirst($i['status'])) ?></span></td>
                    <td>
                        <div class="flex items-center justify-end gap-1">
                            <?php if (can('instructors.edit')) { ?>
                            <a href="<?= e(url('instructors/' . $i['id'] . '/edit')) ?>" class="rounded-lg p-2 text-slate-500 hover:bg-brand-50 hover:text-brand" title="Edit"><i class="fa-solid fa-pen"></i></a>
                            <?php } ?>
                            <?php if (can('instructors.delete')) { ?>
                            <form method="POST" action="<?= e(url('instructors/' . $i['id'] . '/delete')) ?>" data-confirm="Are you sure you want to delete this instructor? Their students will be unassigned." class="inline">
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