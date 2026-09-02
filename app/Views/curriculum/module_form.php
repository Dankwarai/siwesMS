<?php /** @var array $subject @var array|null $module @var array $divisions */ ?>
<div class="mx-auto max-w-2xl">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Add Module</h1>
            <p class="text-sm text-slate-500">For <strong><?= e($subject['name']) ?></strong></p>
        </div>
        <a href="<?= e(url('curriculum/' . $subject['id'])) ?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>

    <form method="POST" action="<?= e(url('curriculum/' . $subject['id'] . '/modules')) ?>" class="card space-y-5">
        <?= csrf_field() ?>
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="label">Module Name <span class="text-red-500">*</span></label>
                <input name="name" required value="<?= e(old('name')) ?>" class="input" placeholder="e.g. Introduction to PHP"></div>
            <div><label class="label">Division</label>
                <select name="division_id" class="input">
                    <option value="">— General (no division) —</option>
                    <?php foreach ($divisions as $d) { ?>
                    <option value="<?= (int) $d['id'] ?>" <?= old('division_id') == $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
                    <?php } ?>
                </select></div>
            <div><label class="label">Default Week</label>
                <input type="number" name="default_week" min="1" max="52" value="<?= e(old('default_week', $module['default_week'] ?? '')) ?>" class="input"></div>
            <div class="sm:col-span-2"><label class="label">Description</label>
                <textarea name="description" rows="3" class="input"><?= e(old('description')) ?></textarea></div>
        </div>
        <div class="flex items-center justify-end gap-3">
            <a href="<?= e(url('curriculum/' . $subject['id'])) ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save Module</button>
        </div>
    </form>

    <?php if ($divisions) { ?>
    <div class="mt-6">
        <h3 class="mb-2 text-sm font-bold uppercase tracking-wide text-slate-400">Existing Divisions</h3>
        <div class="flex flex-wrap gap-2">
            <?php foreach ($divisions as $d) { ?>
            <span class="badge bg-brand-50 text-brand"><?= e($d['name']) ?></span>
            <?php } ?>
        </div>
    </div>
    <?php } ?>
</div>