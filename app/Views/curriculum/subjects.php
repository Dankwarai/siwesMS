<?php /** @var array $subjects */ ?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Subjects</h1>
            <p class="text-sm text-slate-500">Curriculum subjects and their modules.</p>
        </div>
        <div class="flex gap-2">
            <?php if (can('curriculum.create')) { ?>
            <a href="<?= e(url('curriculum/subjects/create')) ?>" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Subject</a>
            <?php } ?>
            <a href="<?= e(url('curriculum')) ?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Overview</a>
        </div>
    </div>

    <div class="card p-0">
        <?php if (!$subjects) { ?>
        <div class="empty-state"><p class="text-sm text-slate-500">No subjects yet.</p></div>
        <?php } else { ?>
        <div class="table-wrap rounded-t-2xl" style="--tw-ring-width:0">
            <table class="table">
                <thead><tr><th>Subject</th><th>Code</th><th>Modules</th><th>Topics</th><th>Divisions</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($subjects as $s) { ?>
                <tr>
                    <td>
                        <a href="<?= e(url('curriculum/' . $s['id'])) ?>" class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg text-white" style="background-color:<?= e($s['color'] ?? '#027DC3') ?>"><i class="fa-solid <?= e($s['icon'] ?? 'fa-book') ?> text-xs"></i></span>
                            <span class="font-semibold text-navy"><?= e($s['name']) ?></span>
                        </a>
                    </td>
                    <td class="text-slate-600"><?= e($s['code']) ?></td>
                    <td class="font-bold text-navy"><?= (int) $s['module_count'] ?></td>
                    <td class="font-bold text-navy"><?= (int) $s['topic_count'] ?></td>
                    <td><?= $s['has_divisions'] ? '<span class="badge bg-brand-50 text-brand">Yes</span>' : '<span class="text-slate-400">—</span>' ?></td>
                    <td><span class="badge <?= $s['is_active'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' ?>"><?= $s['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                    <td>
                        <div class="flex items-center justify-end gap-1">
                            <a href="<?= e(url('curriculum/' . $s['id'])) ?>" class="rounded-lg p-2 text-slate-500 hover:bg-brand-50 hover:text-brand" title="View"><i class="fa-solid fa-eye"></i></a>
                            <?php if (can('curriculum.edit')) { ?>
                            <a href="<?= e(url('curriculum/subjects/' . $s['id'] . '/edit')) ?>" class="rounded-lg p-2 text-slate-500 hover:bg-brand-50 hover:text-brand" title="Edit"><i class="fa-solid fa-pen"></i></a>
                            <?php } ?>
                            <?php if (can('curriculum.delete')) { ?>
                            <form method="POST" action="<?= e(url('curriculum/subjects/' . $s['id'] . '/delete')) ?>" data-confirm="Delete this subject and all its modules/topics?" class="inline">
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