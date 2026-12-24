<?php
/** @var array $pagination @var array $filters @var array $types @var array $subjects */
$rows = $pagination['rows'];
?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Assessments</h1>
            <p class="text-sm text-slate-500">Tests, projects and evaluations across subjects.</p>
        </div>
        <?php if (can('assessments.create')) { ?>
        <a href="<?= e(url('assessments/create')) ?>" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Create Assessment</a>
        <?php } ?>
    </div>

    <form method="GET" action="<?= e(url('assessments')) ?>" class="card flex flex-wrap items-end gap-3">
        <div><label class="label">Type</label>
        <select name="type" class="input">
            <option value="">All</option>
            <?php foreach ($types as $t) { ?>
            <option value="<?= e($t) ?>" <?= $filters['type'] === $t ? 'selected' : '' ?>><?= e(ucwords(str_replace('_',' ',$t))) ?></option>
            <?php } ?>
        </select></div>
        <div><label class="label">Subject</label>
        <select name="subject_id" class="input">
            <option value="">All</option>
            <?php foreach ($subjects as $s) { ?>
            <option value="<?= (int) $s['id'] ?>" <?= (string) $filters['subject_id'] === (string) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
            <?php } ?>
        </select></div>
        <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="<?= e(url('assessments')) ?>" class="btn btn-secondary">Reset</a>
    </form>

    <div class="card p-0">
        <?php if (!$rows) { ?>
        <div class="empty-state"><div class="stat-icon bg-slate-100 text-slate-400"><i class="fa-solid fa-file-pen"></i></div><p class="mt-3 font-semibold text-navy">No assessments yet</p><p class="text-sm text-slate-500">Create assessments to start tracking student performance.</p></div>
        <?php } else { ?>
        <div class="table-wrap rounded-t-2xl" style="--tw-ring-width:0">
            <table class="table">
                <thead><tr><th>Title</th><th>Type</th><th>Subject</th><th>Max</th><th>Pass</th><th>Results</th><th>Date</th><th class="text-right">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $a) { ?>
                <tr>
                    <td><a href="<?= e(url('assessments/' . $a['id'])) ?>" class="font-semibold text-navy hover:text-brand"><?= e($a['title']) ?></a></td>
                    <td><span class="badge bg-brand-50 text-brand"><?= e(ucwords(str_replace('_',' ',$a['assessment_type']))) ?></span></td>
                    <td class="text-slate-600"><?= e($a['subject_name']) ?></td>
                    <td class="text-slate-600"><?= e((string) $a['max_score']) ?></td>
                    <td class="text-slate-600"><?= e((string) $a['pass_score']) ?></td>
                    <td><span class="font-bold text-navy"><?= (int) $a['result_count'] ?></span></td>
                    <td class="text-slate-600"><?= e(fmt_date($a['assessment_date'])) ?></td>
                    <td>
                        <div class="flex items-center justify-end gap-1">
                            <a href="<?= e(url('assessments/' . $a['id'])) ?>" class="rounded-lg p-2 text-slate-500 hover:bg-brand-50 hover:text-brand" title="View"><i class="fa-solid fa-eye"></i></a>
                            <?php if (can('assessments.score')) { ?>
                            <a href="<?= e(url('assessments/' . $a['id'] . '/score')) ?>" class="rounded-lg p-2 text-slate-500 hover:bg-brand-50 hover:text-brand" title="Score"><i class="fa-solid fa-gavel"></i></a>
                            <?php } ?>
                            <?php if (can('assessments.edit')) { ?>
                            <a href="<?= e(url('assessments/' . $a['id'] . '/edit')) ?>" class="rounded-lg p-2 text-slate-500 hover:bg-brand-50 hover:text-brand" title="Edit"><i class="fa-solid fa-pen"></i></a>
                            <?php } ?>
                            <?php if (can('assessments.delete')) { ?>
                            <form method="POST" action="<?= e(url('assessments/' . $a['id'] . '/delete')) ?>" data-confirm="Delete this assessment and its results?" class="inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="rounded-lg p-2 text-slate-500 hover:bg-red-50 hover:text-red-600" title="Delete" aria-label="Delete"><i class="fa-solid fa-trash"></i></button>
                            </form>
                            <?php } ?>
                        </div>
                    </td>
                </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php if (($pagination['pages'] ?? 1) > 1) { require VIEW_PATH . '/layouts/partials/pagination.php'; } ?>
        <?php } ?>
    </div>
</div>