<?php /** @var array|null $instructor @var array $specializations */ ?>
<div class="mx-auto max-w-2xl">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy"><?= $instructor ? 'Edit Instructor' : 'Add Instructor' ?></h1>
            <p class="text-sm text-slate-500"><?= $instructor ? 'Updating instructor profile.' : 'Register a new instructor (a login account is created automatically).' ?></p>
        </div>
        <a href="<?= e(url('instructors')) ?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>

    <form method="POST" enctype="multipart/form-data"
          action="<?= $instructor ? e(url('instructors/' . $instructor['id'] . '/update')) : e(url('instructors')) ?>" class="card space-y-5">
        <?= csrf_field() ?>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Full Name <span class="text-red-500">*</span></label>
                <input name="full_name" required value="<?= e(old('full_name', $instructor['full_name'] ?? '')) ?>" class="input"></div>
            <div><label class="label">Email <span class="text-red-500">*</span></label>
                <input type="email" name="email" required value="<?= e(old('email', $instructor['email'] ?? '')) ?>" class="input"></div>
            <div><label class="label">Phone</label>
                <input name="phone" value="<?= e(old('phone', $instructor['phone'] ?? '')) ?>" class="input"></div>
            <div><label class="label">Specialization</label>
                <select name="specialization" class="input">
                    <option value="">— Select —</option>
                    <?php foreach ($specializations as $s) { ?>
                    <option value="<?= e($s) ?>" <?= old('specialization', $instructor['specialization'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php } ?>
                </select></div>
            <div><label class="label">Status</label>
                <select name="status" class="input">
                    <option value="active" <?= old('status', $instructor['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= old('status', $instructor['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select></div>
            <div><label class="label">Photo</label>
                <input type="file" name="photo" accept="image/*" class="input"></div>
        </div>
        <?php if (!$instructor) { ?>
        <p class="rounded-xl bg-brand-50 px-4 py-3 text-xs text-brand-700">A login account will be created for this instructor.
            Default password: <code class="font-bold">Instructor@2026</code>. They can change it after first login.</p>
        <?php } ?>
        <div class="flex items-center justify-end gap-3">
            <a href="<?= e(url('instructors')) ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save Instructor</button>
        </div>
    </form>
</div>