<?php
/** @var array $pagination @var array $filters @var array $categories */
$rows = $pagination['rows'];
?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Manager Comments</h1>
            <p class="text-sm text-slate-500">Observations and feedback on student performance.</p>
        </div>
        <?php if (can('comments.create')) { ?>
        <a href="<?= e(url('comments/create')) ?>" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Comment</a>
        <?php } ?>
    </div>

    <form method="GET" action="<?= e(url('comments')) ?>" class="card flex flex-wrap items-end gap-3">
        <div><label class="label">Category</label>
        <select name="category" class="input">
            <option value="">All</option>
            <?php foreach ($categories as $c) { ?>
            <option value="<?= e($c['category']) ?>" <?= $filters['category'] === $c['category'] ? 'selected' : '' ?>><?= e(ucfirst($c['category'])) ?></option>
            <?php } ?>
        </select></div>
        <div><label class="label">Search</label><input name="search" value="<?= e($filters['search']) ?>" class="input w-48" placeholder="Student name/ID"></div>
        <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="<?= e(url('comments')) ?>" class="btn btn-secondary">Reset</a>
    </form>

    <div class="space-y-3">
        <?php if (!$rows) { ?>
        <div class="card empty-state"><div class="stat-icon bg-slate-100 text-slate-400"><i class="fa-solid fa-comments"></i></div><p class="mt-3 font-semibold text-navy">No comments yet</p><p class="text-sm text-slate-500">Comments on student progress will appear here.</p></div>
        <?php } ?>
        <?php foreach ($rows as $c) { ?>
        <div class="card">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand"><?= e(strtoupper(substr($c['first_name'],0,1) . substr($c['last_name'],0,1))) ?></span>
                    <div>
                        <a href="<?= e(url('students/' . $c['student_pk'])) ?>" class="font-semibold text-navy hover:text-brand"><?= e($c['first_name'] . ' ' . $c['last_name']) ?></a>
                        <p class="text-xs text-slate-400"><?= e($c['student_id']) ?> • <?= e(fmt_date($c['created_at'])) ?></p>
                    </div>
                </div>
                <div class="flex items-center gap-1">
                    <span class="badge bg-slate-100 text-slate-600"><?= e(ucfirst($c['category'])) ?></span>
                    <?php if (($c['visibility'] ?? '') === 'private') { ?><span class="badge bg-red-100 text-red-700"><i class="fa-solid fa-lock mr-1"></i>Private</span><?php } ?>
                    <?php if (($c['visibility'] ?? '') === 'public') { ?><span class="badge bg-green-100 text-green-700"><i class="fa-solid fa-eye mr-1"></i>Public</span><?php } ?>
                    <?php if (can('comments.delete')) { ?>
                    <form method="POST" action="<?= e(url('comments/' . $c['id'] . '/delete')) ?>" data-confirm="Delete this comment?" class="inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600"><i class="fa-solid fa-trash"></i></button>
                    </form>
                    <?php } ?>
                </div>
            </div>
            <p class="mt-3 text-sm text-slate-600"><?= e($c['comment']) ?></p>
            <?php if ($c['manager_name']) { ?>
            <p class="mt-2 text-xs text-slate-400">— <?= e($c['manager_name']) ?></p>
            <?php } ?>
        </div>
        <?php } ?>
        <?php if (($pagination['pages'] ?? 1) > 1) { require VIEW_PATH . '/layouts/partials/pagination.php'; } ?>
    </div>
</div>