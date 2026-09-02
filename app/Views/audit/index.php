<?php
/** @var array $pagination @var array $filters @var array $modules */
$rows = $pagination['rows'];
?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Audit Log</h1>
            <p class="text-sm text-slate-500">Security and activity records.</p>
        </div>
    </div>

    <form method="GET" action="<?= e(url('audit-logs')) ?>" class="card flex flex-wrap items-end gap-3">
        <div><label class="label">Module</label>
        <select name="module" class="input">
            <option value="">All</option>
            <?php foreach ($modules as $m) { ?>
            <option value="<?= e($m['module']) ?>" <?= $filters['module'] === $m['module'] ? 'selected' : '' ?>><?= e($m['module']) ?></option>
            <?php } ?>
        </select></div>
        <div><label class="label">Action</label><input name="action" value="<?= e($filters['action']) ?>" class="input w-48" placeholder="e.g. students.create"></div>
        <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-filter"></i> Filter</button>
    </form>

    <div class="card p-0">
        <?php if (!$rows) { ?>
        <div class="empty-state"><p class="text-sm text-slate-500">No audit records found.</p></div>
        <?php } else { ?>
        <div class="table-wrap rounded-t-2xl" style="--tw-ring-width:0">
            <table class="table">
                <thead><tr><th>When</th><th>User</th><th>Action</th><th>Module</th><th>Description</th><th>IP</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r) { ?>
                <tr>
                    <td class="whitespace-nowrap text-slate-600"><?= e(fmt_date($r['created_at'])) ?> <span class="text-xs text-slate-400"><?= e(date('H:i', strtotime($r['created_at']))) ?></span></td>
                    <td><span class="font-semibold text-navy"><?= e($r['username'] ?? 'system') ?></span><span class="block text-xs text-slate-400">#<?= (int) $r['user_id'] ?></span></td>
                    <td><code class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] text-slate-700"><?= e($r['action']) ?></code></td>
                    <td><span class="badge bg-brand-50 text-brand"><?= e($r['module']) ?></span></td>
                    <td class="max-w-md text-slate-600"><?= e($r['description'] ?? '—') ?></td>
                    <td class="text-xs text-slate-400"><?= e($r['ip_address'] ?? '—') ?></td>
                </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php if (($pagination['pages'] ?? 1) > 1) { require VIEW_PATH . '/layouts/partials/pagination.php'; } ?>
        <?php } ?>
    </div>
</div>