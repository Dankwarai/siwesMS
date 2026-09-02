<?php /** @var array|null $user @var array $roles @var array $userRoles */ ?>
<div class="mx-auto max-w-2xl">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy"><?= $user ? 'Edit User' : 'Add User' ?></h1>
            <p class="text-sm text-slate-500"><?= $user ? 'Update this user account.' : 'Create a new system account.' ?></p>
        </div>
        <a href="<?= e(url('users')) ?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>

    <form method="POST"
          action="<?= $user ? e(url('users/' . $user['id'] . '/update')) : e(url('users')) ?>" class="card space-y-5">
        <?= csrf_field() ?>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Full Name <span class="text-red-500">*</span></label>
                <input name="name" required value="<?= e(old('name', $user['name'] ?? '')) ?>" class="input"></div>
            <div><label class="label">Email <span class="text-red-500">*</span></label>
                <input type="email" name="email" required value="<?= e(old('email', $user['email'] ?? '')) ?>" class="input"></div>
            <div><label class="label">Username <span class="text-red-500">*</span></label>
                <input name="username" <?= $user ? 'disabled' : 'required' ?> value="<?= e(old('username', $user['username'] ?? '')) ?>" class="input"></div>
            <div><label class="label"><?= $user ? 'New Password (leave blank to keep)' : 'Password' ?></label>
                <input type="password" name="password" autocomplete="new-password" class="input"></div>
            <div><label class="label">Status</label>
                <select name="status" class="input">
                    <option value="active" <?= old('status', $user['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= old('status', $user['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select></div>
            <div class="sm:col-span-2"><label class="label">Roles</label>
                <div class="mt-2 flex flex-wrap gap-3">
                    <?php foreach ($roles as $r) { ?>
                    <label class="chip-check">
                        <input type="checkbox" name="roles[]" value="<?= (int) $r['id'] ?>" <?= ($r['slug'] ?? '') === 'student' ? 'data-student-role' : '' ?> <?= in_array((int) $r['id'], $userRoles ?? [], true) ? 'checked' : '' ?>>
                        <span><?= e(ucwords($r['name'])) ?></span>
                    </label>
                    <?php } ?>
                </div>
                <p id="student-role-hint" class="mt-2 hidden text-xs text-amber-600"><i class="fa-solid fa-circle-info mr-1"></i>A <strong>Student</strong> role only grants a login account. To appear in the student list and be assigned a batch/manager/program, create the profile under <strong>Students &rarr; Register Student</strong>.</p></div>
        </div>
        <div class="flex items-center justify-end gap-3">
            <a href="<?= e(url('users')) ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save User</button>
        </div>
    </form>
</div>
<script>
(function () {
    var cb = document.querySelector('[data-student-role]');
    var hint = document.getElementById('student-role-hint');
    if (!cb || !hint) return;
    function toggle() { hint.classList.toggle('hidden', !cb.checked); }
    cb.addEventListener('change', toggle);
    toggle();
})();
</script>