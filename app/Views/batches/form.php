<?php /** @var array|null $batch @var array $dayOptions */ ?>
<div class="mx-auto max-w-2xl">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy"><?= $batch ? 'Edit Batch' : 'Create Batch' ?></h1>
            <p class="text-sm text-slate-500"><?= $batch ? 'Updating this training batch.' : 'Create a new training intake group.' ?></p>
        </div>
        <a href="<?= e(url('batches')) ?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>

    <form method="POST"
          action="<?= $batch ? e(url('batches/' . $batch['id'] . '/update')) : e(url('batches')) ?>" class="card space-y-5">
        <?= csrf_field() ?>
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="label">Batch Name <span class="text-red-500">*</span></label>
                <input name="name" required value="<?= e(old('name', $batch['name'] ?? '')) ?>" class="input" placeholder="e.g. Batch A – Front-End"></div>
            <div class="sm:col-span-2"><label class="label">Description</label>
                <textarea name="description" rows="3" class="input"><?= e(old('description', $batch['description'] ?? '')) ?></textarea></div>
            <div><label class="label">Start Date</label>
                <input type="date" name="start_date" value="<?= e(old('start_date', $batch['start_date'] ?? '')) ?>" class="input"></div>
            <div><label class="label">End Date</label>
                <input type="date" name="end_date" value="<?= e(old('end_date', $batch['end_date'] ?? '')) ?>" class="input"></div>
            <div><label class="label">Weeks Count</label>
                <input type="number" name="weeks_count" min="1" max="52" value="<?= e(old('weeks_count', $batch['weeks_count'] ?? 12)) ?>" class="input"></div>
            <div><label class="label">Max Students</label>
                <input type="number" name="max_students" min="1" max="500" value="<?= e(old('max_students', $batch['max_students'] ?? 20)) ?>" class="input"></div>
            <div><label class="label">Start Time</label>
                <input type="time" name="start_time" value="<?= e(old('start_time', $batch['start_time'] ?? '09:00')) ?>" class="input"></div>
            <div><label class="label">End Time</label>
                <input type="time" name="end_time" value="<?= e(old('end_time', $batch['end_time'] ?? '13:00')) ?>" class="input"></div>
            <div class="sm:col-span-2"><label class="label">Training Days</label>
                <div class="mt-2 flex flex-wrap gap-2">
                    <?php $selectedDays = array_filter(explode(',', (string) ($batch['training_days'] ?? 'Monday,Tuesday,Wednesday,Thursday,Friday'))); ?>
                    <?php foreach ($dayOptions as $day) { ?>
                    <label class="chip-check">
                        <input type="checkbox" name="training_days[]" value="<?= e($day) ?>" <?= in_array($day, (array) old('training_days', $selectedDays), true) ? 'checked' : '' ?>>
                        <span><?= e($day) ?></span>
                    </label>
                    <?php } ?>
                </div></div>
            <div><label class="label">Status</label>
                <select name="status" class="input">
                    <option value="active" <?= old('status', $batch['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= old('status', $batch['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    <option value="archived" <?= old('status', $batch['status'] ?? '') === 'archived' ? 'selected' : '' ?>>Archived</option>
                </select></div>
        </div>
        <div class="flex items-center justify-end gap-3">
            <a href="<?= e(url('batches')) ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save Batch</button>
        </div>
    </form>
</div>