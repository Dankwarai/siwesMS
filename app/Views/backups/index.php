<?php /** @var array $backups @var string $backupPath @var bool $canCreate */ ?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Database Backups</h1>
            <p class="text-sm text-slate-500">Store: <code class="text-xs"><?= e($backupPath) ?></code></p>
        </div>
        <?php if ($canCreate && can('backup.create')) { ?>
        <form method="POST" action="<?= e(url('backups')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-primary" data-confirm="Create a new database backup now?"><i class="fa-solid fa-database"></i> Create Backup</button>
        </form>
        <?php } ?>
    </div>

    <?php if (!$canCreate) { ?>
    <div class="card !border-amber-200 !bg-amber-50 text-sm text-amber-700"><i class="fa-solid fa-triangle-exclamation mr-1"></i>The backup folder is not writable. Ensure <code class="font-mono"><?= e($backupPath) ?></code> exists and is writable (0755).</div>
    <?php } ?>

    <div class="card p-0">
        <?php if (!$backups) { ?>
        <div class="empty-state"><div class="stat-icon bg-slate-100 text-slate-400"><i class="fa-solid fa-database"></i></div><p class="mt-3 font-semibold text-navy">No backups yet</p><p class="text-sm text-slate-500">Create your first backup to protect your data.</p></div>
        <?php } else { ?>
        <div class="table-wrap rounded-t-2xl" style="--tw-ring-width:0">
            <table class="table">
                <thead><tr><th>File</th><th>Type</th><th>Size</th><th>Created</th><th class="text-right">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($backups as $b) { ?>
                <tr>
                    <td class="font-mono text-sm text-navy"><?= e($b['filename']) ?></td>
                    <td><span class="badge bg-brand-50 text-brand"><?= e(ucfirst($b['backup_type'])) ?></span></td>
                    <td class="text-slate-600"><?= e(human_filesize((int) $b['file_size'])) ?></td>
                    <td class="text-slate-600"><?= e(time_ago($b['created_at'])) ?></td>
                    <td>
                        <div class="flex items-center justify-end gap-1">
                            <a href="<?= e(url('backups/' . $b['id'] . '/download')) ?>" class="rounded-lg p-2 text-slate-500 hover:bg-brand-50 hover:text-brand" title="Download"><i class="fa-solid fa-download"></i></a>
                            <?php if (can('backup.delete')) { ?>
                            <form method="POST" action="<?= e(url('backups/' . $b['id'] . '/delete')) ?>" data-confirm="Delete this backup file?" class="inline">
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