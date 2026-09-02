<?php /** @var array|null $subject @var bool $hasDivisionDefault */ ?>
<div class="mx-auto max-w-2xl">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy"><?= $subject ? 'Edit Subject' : 'Add Subject' ?></h1>
            <p class="text-sm text-slate-500"><?= $subject ? 'Update this curriculum subject.' : 'Add a new subject to the training curriculum.' ?></p>
        </div>
        <a href="<?= e(url('curriculum/subjects')) ?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>

    <form method="POST"
          action="<?= $subject ? e(url('curriculum/subjects/' . $subject['id'] . '/update')) : e(url('curriculum/subjects')) ?>" class="card space-y-5">
        <?= csrf_field() ?>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Subject Name <span class="text-red-500">*</span></label>
                <input name="name" required value="<?= e(old('name', $subject['name'] ?? '')) ?>" class="input" placeholder="e.g. HTML & CSS"></div>
            <div><label class="label">Code <span class="text-red-500">*</span></label>
                <input name="code" value="<?= e(old('code', $subject['code'] ?? '')) ?>" class="input" placeholder="e.g. WEB101"></div>
            <div class="sm:col-span-2"><label class="label">Description</label>
                <textarea name="description" rows="3" class="input"><?= e(old('description', $subject['description'] ?? '')) ?></textarea></div>
            <div><label class="label">Color</label>
                <input type="color" name="color" value="<?= e(old('color', $subject['color'] ?? '#027DC3')) ?>" class="input h-11"></div>
            <div><label class="label">Icon</label>
                <select name="icon" class="input">
                    <?php $icons = ['fa-book','fa-laptop-code','fa-network-wired','fa-database','fa-video','fa-camera','fa-robot','fa-chart-line','fa-palette']; ?>
                    <?php foreach ($icons as $icon) { ?>
                    <option value="<?= e($icon) ?>" <?= old('icon', $subject['icon'] ?? 'fa-book') === $icon ? 'selected' : '' ?>><?= e($icon) ?></option>
                    <?php } ?>
                </select></div>
            <div><label class="label">Modules</label>
                <label class="mt-1 flex cursor-pointer items-center gap-2">
                    <input type="checkbox" name="has_divisions" value="1" <?= $subject ? ($subject['has_divisions'] ? 'checked' : '') : ($hasDivisionDefault ? 'checked' : '') ?> class="h-4 w-4 rounded border-slate-300 text-brand focus:ring-brand">
                    <span class="text-sm text-slate-600">Group modules by divisions (e.g. Front-End / Back-End)</span>
                </label></div>
            <div class="flex items-end"><label class="flex cursor-pointer items-center gap-2">
                <input type="checkbox" name="is_active" value="1" <?= !$subject || $subject['is_active'] ? 'checked' : '' ?> class="h-4 w-4 rounded border-slate-300 text-brand focus:ring-brand">
                <span class="text-sm font-semibold text-navy">Active</span>
            </label></div>
        </div>
        <div class="flex items-center justify-end gap-3">
            <a href="<?= e(url('curriculum/subjects')) ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save Subject</button>
        </div>
    </form>
</div>