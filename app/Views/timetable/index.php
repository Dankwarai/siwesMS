<?php /** @var array $rows @var array $warnings @var array $filters @var array $batches */ ?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Timetable</h1>
            <p class="text-sm text-slate-500">Weekly training schedule across batches.</p>
        </div>
        <?php if (can('timetable.create')) { ?>
        <a href="<?= e(url('timetable/create')) ?>" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Session</a>
        <?php } ?>
    </div>

    <form method="GET" action="<?= e(url('timetable')) ?>" class="card flex flex-wrap items-end gap-3">
        <input type="hidden" name="view" value="<?= e($filters['view']) ?>">
        <div><label class="label">Batch</label>
        <select name="batch_id" class="input">
            <option value="">All batches</option>
            <?php foreach ($batches as $b) { ?>
            <option value="<?= (int) $b['id'] ?>" <?= (string) $filters['batch_id'] === (string) $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
            <?php } ?>
        </select></div>
        <?php if ($filters['view'] === 'list') { ?>
        <div><label class="label">Day</label>
        <select name="day" class="input">
            <?php foreach (['today','monday','tuesday','wednesday','thursday','friday','saturday','sunday'] as $d) { ?>
            <option value="<?= e($d) ?>" <?= $filters['day'] === $d ? 'selected' : '' ?>><?= e(ucfirst($d)) ?></option>
            <?php } ?>
        </select></div>
        <?php } ?>
        <div><label class="label">Week</label>
        <input type="number" name="week" min="1" max="52" value="<?= (int) $filters['week'] ?: '' ?>" class="input w-24" placeholder="All"></div>
        <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-filter"></i> Filter</button>
        <?php if ($filters['view'] === 'grid') { ?>
        <a href="<?= e(url('timetable', ['view' => 'list'])) ?>" class="btn btn-secondary"><i class="fa-solid fa-list"></i> List View</a>
        <?php } ?>
        <a href="<?= e(url('timetable')) ?>" class="btn btn-secondary">Reset</a>
    </form>

    <div class="flex gap-2">
        <a href="<?= e(url('timetable', ['view' => 'list'])) ?>" class="btn btn-sm <?= $filters['view'] === 'list' ? 'btn-primary' : 'btn-secondary' ?>"><i class="fa-solid fa-list"></i> List</a>
        <a href="<?= e(url('timetable', ['view' => 'grid'])) ?>" class="btn btn-sm <?= $filters['view'] === 'grid' ? 'btn-primary' : 'btn-secondary' ?>"><i class="fa-solid fa-table-columns"></i> Week Grid</a>
    </div>

    <?php if ($warnings) { ?>
    <div class="card !border-red-200 !bg-red-50">
        <?php foreach ($warnings as $w) { ?>
        <p class="flex items-center gap-2 py-0.5 text-sm text-red-700"><i class="fa-solid fa-triangle-exclamation"></i><?= e($w) ?></p>
        <?php } ?>
    </div>
    <?php } ?>

    <?php if ($filters['view'] === 'grid'): ?>
    <div class="card p-0">
        <?php if (!$rows) { ?>
        <div class="empty-state"><div class="stat-icon bg-slate-100 text-slate-400"><i class="fa-solid fa-calendar-days"></i></div><p class="mt-3 font-semibold text-navy">No sessions found</p><p class="text-sm text-slate-500">Select a batch and week, or add sessions.</p></div>
        <?php } else { ?>
        <div class="overflow-x-auto">
            <div class="grid min-w-max grid-cols-5 gap-3 p-5">
                <?php foreach ($grid as $day => $sessions) { ?>
                <div class="min-h-[180px] rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                    <div class="mb-2 text-center text-xs font-bold uppercase tracking-wide text-slate-500"><?= e($day) ?></div>
                    <?php if (!$sessions) { ?>
                    <p class="text-center text-xs text-slate-300">—</p>
                    <?php } else { ?>
                    <div class="space-y-2">
                        <?php foreach ($sessions as $s) { ?>
                        <div class="rounded-lg p-2.5 shadow-sm" style="background-color:<?= e($s['subject_color'] ?? '#E2EDF7') ?>">
                            <div class="flex items-center gap-1.5 text-[11px] font-bold text-slate-800">
                                <i class="fa-solid <?= e($s['subject_icon'] ?? 'fa-book') ?>"></i>
                                <span><?= e($s['subject']) ?></span>
                            </div>
                            <div class="mt-0.5 text-[11px] font-medium text-slate-700"><?= e(substr($s['start_time'], 0, 5)) ?>–<?= e(substr($s['end_time'], 0, 5)) ?></div>
                            <div class="text-[10px] text-slate-600"><?= e($s['batch_name']) ?><?= $s['module_name'] ? ' • ' . e($s['module_name']) : '' ?></div>
                            <div class="mt-1"><span class="badge bg-white/70 text-slate-700"><?= e(ucwords(str_replace('/',' / ', $s['training_type']))) ?></span></div>
                        </div>
                        <?php } ?>
                    </div>
                    <?php } ?>
                </div>
                <?php } ?>
            </div>
            <div class="border-t border-slate-100 px-5 py-3 text-xs text-slate-400">Showing Week <?= (int) $filters['week'] ?: '—' ?> for <span class="font-semibold text-slate-600"><?= e($filters['batch_id'] ? ($rows[0]['batch_name'] ?? 'selected batch') : 'first active batch') ?></span>. Choose a batch and week, then press Filter.</div>
        </div>
        <?php } ?>
    </div>
    <?php else: ?>

    <div class="card p-0">
        <?php if (!$rows) { ?>
        <div class="empty-state"><div class="stat-icon bg-slate-100 text-slate-400"><i class="fa-solid fa-calendar-days"></i></div><p class="mt-3 font-semibold text-navy">No sessions found</p><p class="text-sm text-slate-500">Adjust your filters or add sessions.</p></div>
        <?php } else { ?>
        <div class="table-wrap rounded-t-2xl" style="--tw-ring-width:0">
            <table class="table">
                <thead><tr><th>Week</th><th>Day</th><th>Time</th><th>Subject</th><th>Batch</th><th>Type</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r) { ?>
                <tr>
                    <td><span class="badge bg-brand-50 text-brand"><?= (int) $r['week'] ?></span></td>
                    <td class="font-medium text-navy"><?= e(ucfirst($r['day'])) ?></td>
                    <td class="text-slate-600"><?= e(substr($r['start_time'], 0, 5)) ?> – <?= e(substr($r['end_time'], 0, 5)) ?></td>
                    <td>
                        <span class="flex items-center gap-2">
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg text-white" style="background-color:<?= e($r['subject_color'] ?? '#027DC3') ?>"><i class="fa-solid <?= e($r['subject_icon'] ?? 'fa-book') ?> text-[10px]"></i></span>
                            <span class="font-semibold text-navy"><?= e($r['subject']) ?></span>
                        </span>
                        <?php if ($r['module_name']) { ?><span class="block text-xs text-slate-400"><?= e($r['module_name']) ?><?= $r['topic_name'] ? ' • ' . e($r['topic_name']) : '' ?></span><?php } ?>
                    </td>
                    <td class="text-slate-600"><?= e($r['batch_name']) ?></td>
                    <td><span class="badge bg-slate-100 text-slate-700"><?= e(ucwords(str_replace('/',' / ', $r['training_type']))) ?></span></td>
                    <td><span class="badge <?= e(status_badge($r['status'])) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                    <td>
                        <div class="flex items-center justify-end gap-1">
                            <?php if (can('timetable.edit')) { ?>
                            <a href="<?= e(url('timetable/' . $r['id'] . '/edit')) ?>" class="rounded-lg p-2 text-slate-500 hover:bg-brand-50 hover:text-brand" title="Edit"><i class="fa-solid fa-pen"></i></a>
                            <?php } ?>
                            <?php if (can('timetable.delete')) { ?>
                            <form method="POST" action="<?= e(url('timetable/' . $r['id'] . '/delete')) ?>" data-confirm="Delete this timetable session?" class="inline">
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
    <?php endif; ?>
</div>