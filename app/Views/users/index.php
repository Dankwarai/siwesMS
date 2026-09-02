<?php /** @var array $pagination */ ?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Users</h1>
            <p class="text-sm text-slate-500">System accounts and access.</p>
        </div>
        <?php if (can('users.create')) { ?>
        <a href="<?= e(url('users/create')) ?>" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add User</a>
        <?php } ?>
    </div>

    <div class="card p-0">
        <?php if (!$pagination['rows']) { ?>
        <div class="empty-state"><div class="stat-icon bg-slate-100 text-slate-400"><i class="fa-solid fa-users"></i></div><p class="mt-3 font-semibold text-navy">No users yet</p><p class="text-sm text-slate-500">Add users to grant system access.</p></div>
        <?php } else { ?>
        <div class="table-wrap rounded-t-2xl" style="--tw-ring-width:0">
            <table class="table">
                <thead><tr><th>User</th><th>Username</th><th>Roles</th><th>Status</th><th>Last Login</th><th class="text-right">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($pagination['rows'] as $u) { ?>
                <?php $roles = \App\Models\User::rolesFor((int) $u['id']); ?>
                <tr>
                    <td>
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand"><?= e(strtoupper(substr((string) $u['name'], 0, 1))) ?></span>
                            <span><span class="block font-semibold text-navy"><?= e($u['name']) ?></span><span class="block text-xs text-slate-400"><?= e($u['email']) ?></span></span>
                        </div>
                    </td>
                    <td class="text-slate-600"><?= e($u['username']) ?></td>
                    <td><div class="flex flex-wrap gap-1">
                        <?php foreach ($roles as $r) { ?><span class="badge bg-brand-50 text-brand"><?= e(ucwords($r['name'])) ?></span><?php } ?>
                        <?php if (!$roles) { ?><span class="text-slate-400">—</span><?php } ?>
                    </div></td>
                    <td><span class="badge <?= e(status_badge($u['status'])) ?>"><?= e(ucfirst($u['status'])) ?></span></td>
                    <td class="text-slate-600"><?= $u['last_login_at'] ? e(time_ago($u['last_login_at'])) : '—' ?></td>
                    <td>
                        <div class="flex items-center justify-end gap-1">
                            <?php if (can('users.edit')) { ?>
                            <a href="<?= e(url('users/' . $u['id'] . '/edit')) ?>" class="rounded-lg p-2 text-slate-500 hover:bg-brand-50 hover:text-brand" title="Edit"><i class="fa-solid fa-pen"></i></a>
                            <?php } ?>
                            <?php if (can('users.delete') && (int) $u['id'] !== auth_id()) { ?>
                            <form method="POST" action="<?= e(url('users/' . $u['id'] . '/delete')) ?>" data-confirm="Delete this user account?" class="inline">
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