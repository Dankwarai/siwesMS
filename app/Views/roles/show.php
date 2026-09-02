<?php
/** @var array $role @var array $permissionGroups @var array $rolePermissions */
?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy"><?= e(ucwords($role['name'])) ?></h1>
            <p class="text-sm text-slate-500"><?= e($role['description'] ?? '') ?></p>
        </div>
        <a href="<?= e(url('roles')) ?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>

    <div class="card p-0">
        <div class="border-b border-slate-100 px-5 py-4 flex items-center justify-between">
            <h2 class="font-bold text-navy">Permissions</h2>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" id="check-all" class="h-4 w-4 rounded border-slate-300 text-brand focus:ring-brand"> Select all
            </label>
        </div>
        <form method="POST" action="<?= e(url('roles/' . $role['id'] . '/permissions')) ?>">
            <?= csrf_field() ?>
            <div class="grid gap-6 p-5 lg:grid-cols-2">
                <?php foreach ($permissionGroups as $module => $perms) { ?>
                <div class="rounded-2xl border border-slate-100 p-4">
                    <p class="mb-3 text-xs font-bold uppercase tracking-wide text-brand"><i class="fa-solid fa-gear mr-1"></i><?= e(ucwords($module)) ?></p>
                    <div class="grid gap-2">
                        <?php foreach ($perms as $p) { ?>
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1 hover:bg-slate-50">
                            <input type="checkbox" name="permissions[]" value="<?= (int) $p['id'] ?>"
                                   <?= in_array((int) $p['id'], $rolePermissions, true) ? 'checked' : '' ?>
                                   class="perm-check h-4 w-4 rounded border-slate-300 text-brand focus:ring-brand">
                            <span class="text-sm text-slate-600"><?= e($p['name']) ?></span>
                        </label>
                        <?php } ?>
                    </div>
                </div>
                <?php } ?>
            </div>
            <?php if (can('roles.manage')) { ?>
            <div class="border-t border-slate-100 px-5 py-4 text-right">
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save Permissions</button>
            </div>
            <?php } ?>
        </form>
    </div>
</div>

<script>
(function () {
    var checkAll = document.getElementById('check-all');
    if (!checkAll) return;
    var boxes = document.querySelectorAll('.perm-check');
    checkAll.addEventListener('change', function () {
        boxes.forEach(function (b) { b.checked = checkAll.checked; });
    });
})();
</script>