<?php /** @var array $module @var array|null $topic */ ?>
<div class="mx-auto max-w-2xl">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Add Topic</h1>
            <p class="text-sm text-slate-500">For module <strong><?= e($module['name']) ?></strong><?= $module['default_week'] ? ' (default week ' . (int) $module['default_week'] . ')' : '' ?></p>
        </div>
        <a href="<?= e(url('curriculum/' . $module['subject_id'])) ?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>

    <form method="POST" action="<?= e(url('modules/' . $module['id'] . '/topics')) ?>" class="card space-y-5">
        <?= csrf_field() ?>
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="label">Topic Name <span class="text-red-500">*</span></label>
                <input name="name" required value="<?= e(old('name')) ?>" class="input" placeholder="e.g. PHP Variables and Data Types"></div>
            <div><label class="label">Default Week</label>
                <input type="number" name="default_week" min="1" max="52" value="<?= e(old('default_week', $module['default_week'] ?? '')) ?>" class="input"></div>
            <div><label class="label">Est. Minutes</label>
                <input type="number" name="est_minutes" min="5" max="480" value="<?= e(old('est_minutes', 60)) ?>" class="input"></div>
            <div class="sm:col-span-2"><label class="label">Description</label>
                <textarea name="description" rows="3" class="input"><?= e(old('description')) ?></textarea></div>
        </div>
        <div class="flex items-center justify-end gap-3">
            <a href="<?= e(url('curriculum/' . $module['subject_id'])) ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save Topic</button>
        </div>
    </form>
</div>