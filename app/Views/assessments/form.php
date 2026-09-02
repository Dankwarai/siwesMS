<?php
/** @var array|null $assessment @var array $types @var array $subjects */
$allModules = \App\Database::fetchAll('SELECT id, name, subject_id FROM modules WHERE deleted_at IS NULL ORDER BY subject_id, sort_order');
?>
<div class="mx-auto max-w-3xl">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy"><?= $assessment ? 'Edit Assessment' : 'Create Assessment' ?></h1>
            <p class="text-sm text-slate-500"><?= $assessment ? 'Update this assessment.' : 'Create a new assessment to evaluate students.' ?></p>
        </div>
        <a href="<?= e(url('assessments')) ?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>

    <form method="POST"
          action="<?= $assessment ? e(url('assessments/' . $assessment['id'] . '/update')) : e(url('assessments')) ?>" class="card space-y-5">
        <?= csrf_field() ?>
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="label">Title <span class="text-red-500">*</span></label>
                <input name="title" required value="<?= e(old('title', $assessment['title'] ?? '')) ?>" class="input" placeholder="e.g. Mid-Term Practical Exam"></div>
            <div><label class="label">Type</label>
                <select name="assessment_type" class="input">
                    <?php foreach ($types as $t) { ?>
                    <option value="<?= e($t) ?>" <?= old('assessment_type', $assessment['assessment_type'] ?? 'assignment') === $t ? 'selected' : '' ?>><?= e(ucwords(str_replace('_',' ',$t))) ?></option>
                    <?php } ?>
                </select></div>
            <div><label class="label">Subject <span class="text-red-500">*</span></label>
                <select name="subject_id" required class="input">
                    <option value="">— Select subject —</option>
                    <?php foreach ($subjects as $s) { ?>
                    <option value="<?= (int) $s['id'] ?>" <?= (int) old('subject_id', $assessment['subject_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                    <?php } ?>
                </select></div>
            <div><label class="label">Module</label>
                <select name="module_id" class="input">
                    <option value="">— None —</option>
                    <?php foreach ($allModules as $m) { ?>
                    <option value="<?= (int) $m['id'] ?>" <?= (int) old('module_id', $assessment['module_id'] ?? 0) === (int) $m['id'] ? 'selected' : '' ?>>[<?= e(\App\Database::scalar('SELECT name FROM subjects WHERE id = ?', [(int) $m['subject_id']]) ?: '?') ?>] <?= e($m['name']) ?></option>
                    <?php } ?>
                </select></div>
            <div><label class="label">Max Score</label>
                <input type="number" name="max_score" min="1" step="0.5" value="<?= e(old('max_score', $assessment['max_score'] ?? 100)) ?>" class="input"></div>
            <div><label class="label">Pass Score</label>
                <input type="number" name="pass_score" min="0" step="0.5" value="<?= e(old('pass_score', $assessment['pass_score'] ?? 50)) ?>" class="input"></div>
            <div><label class="label">Assessment Date</label>
                <input type="date" name="assessment_date" value="<?= e(old('assessment_date', $assessment['assessment_date'] ?? '')) ?>" class="input"></div>
            <div><label class="label">Due Date</label>
                <input type="date" name="due_date" value="<?= e(old('due_date', $assessment['due_date'] ?? '')) ?>" class="input"></div>
            <div class="sm:col-span-2"><label class="label">Description</label>
                <textarea name="description" rows="3" class="input"><?= e(old('description', $assessment['description'] ?? '')) ?></textarea></div>
        </div>
        <div class="flex items-center justify-end gap-3">
            <a href="<?= e(url('assessments')) ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save Assessment</button>
        </div>
    </form>
</div>