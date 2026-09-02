<?php
/** @var array $rows @var array $filters @var int $pages @var int $count @var array $subjects */
?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Progress Tracking</h1>
            <p class="text-sm text-slate-500">Student progress across the curriculum.</p>
        </div>
        <?php if (can('progress.record')) { ?>
        <a href="<?= e(url('progress/record')) ?>" class="btn btn-primary"><i class="fa-solid fa-chart-line"></i> Record Progress</a>
        <?php } ?>
    </div>

    <form method="GET" action="<?= e(url('progress')) ?>" class="card flex flex-wrap items-end gap-3">
        <div><label class="label">Status</label>
        <select name="status" class="input">
            <option value="">All</option>
            <?php foreach (['not_started','in_progress','completed','needs_improvement'] as $st) { ?>
            <option value="<?= e($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= e(ucwords(str_replace('_',' ',$st))) ?></option>
            <?php } ?>
        </select></div>
        <div><label class="label">Subject</label>
        <select name="subject_id" class="input">
            <option value="">All</option>
            <?php foreach ($subjects as $s) { ?>
            <option value="<?= (int) $s['id'] ?>" <?= (string) $filters['subject_id'] === (string) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
            <?php } ?>
        </select></div>
        <div><label class="label">Search</label><input name="search" value="<?= e($filters['search']) ?>" class="input w-48" placeholder="Student name/ID"></div>
        <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="<?= e(url('progress')) ?>" class="btn btn-secondary">Reset</a>
    </form>

    <div class="card p-0">
        <?php if (!$rows) { ?>
        <div class="empty-state"><div class="stat-icon bg-slate-100 text-slate-400"><i class="fa-solid fa-chart-simple"></i></div><p class="mt-3 font-semibold text-navy">No progress records</p><p class="text-sm text-slate-500">Progress records will appear here once recorded.</p></div>
        <?php } else { ?>
        <div class="table-wrap rounded-t-2xl" style="--tw-ring-width:0">
            <table class="table">
                <thead><tr><th>Student</th><th>Subject</th><th>Topic</th><th>Week</th><th>Status</th><th>Score</th><th>Date</th><th class="text-right">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r) { ?>
                <tr>
                    <td><a href="<?= e(url('students/' . $r['student_pk'])) ?>" class="font-semibold text-navy hover:text-brand"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></a><span class="block text-xs text-slate-400"><?= e($r['student_id']) ?></span></td>
                    <td class="text-slate-600"><?= e($r['subject_name']) ?></td>
                    <?php $topic = \App\Database::fetch('SELECT name FROM topics WHERE id = ?', [(int) $r['topic_id']]); ?>
                    <td class="text-slate-600"><?= e($topic['name'] ?? '—') ?></td>
                    <td class="text-slate-600"><?= $r['week'] ? 'W' . (int) $r['week'] : '—' ?></td>
                    <td><span class="badge <?= e(status_badge($r['progress_status'])) ?>"><?= e(ucwords(str_replace('_',' ',$r['progress_status']))) ?></span></td>
                    <td class="font-bold text-navy"><?= $r['score'] !== null ? (int) $r['score'] . '%' : '—' ?></td>
                    <td class="text-slate-600"><?= e(fmt_date($r['progress_date'])) ?></td>
                    <td>
                        <div class="flex items-center justify-end gap-1">
                            <?php if (can('progress.edit')) { ?>
                            <a href="<?= e(url('progress/' . $r['id'] . '/edit')) ?>" class="rounded-lg p-2 text-slate-500 hover:bg-brand-50 hover:text-brand" title="Edit"><i class="fa-solid fa-pen"></i></a>
                            <form method="POST" action="<?= e(url('progress/' . $r['id'] . '/delete')) ?>" data-confirm="Delete this progress record?" class="inline">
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
        <?php if (($pagination['pages'] ?? 1) > 1) { require VIEW_PATH . '/layouts/partials/pagination.php'; } ?>
        <?php } ?>
    </div>
</div>