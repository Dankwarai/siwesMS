<?php /** @var array $students */ ?>
<div class="mx-auto max-w-2xl">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Add Comment</h1>
            <p class="text-sm text-slate-500">Record feedback for a student.</p>
        </div>
        <a href="<?= e(url('comments')) ?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>

    <form method="POST" action="<?= e(url('comments')) ?>" class="card space-y-5">
        <?= csrf_field() ?>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Student <span class="text-red-500">*</span></label>
                <select name="student_id" required class="input">
                    <option value="">— Select student —</option>
                    <?php foreach ($students as $st) { ?>
                    <option value="<?= (int) $st['id'] ?>" <?= (int) old('student_id') === (int) $st['id'] ? 'selected' : '' ?>><?= e($st['student_id'] . ' — ' . $st['first_name'] . ' ' . $st['last_name']) ?></option>
                    <?php } ?>
                </select></div>
            <div><label class="label">Type</label>
                <select name="comment_type" class="input">
                    <?php foreach (['daily','weekly','performance','behavior','technical','final'] as $t) { ?>
                    <option value="<?= e($t) ?>" <?= old('comment_type', 'weekly') === $t ? 'selected' : '' ?>><?= e(ucfirst($t)) ?></option>
                    <?php } ?>
                </select></div>
            <div><label class="label">Category</label>
                <select name="category" class="input">
                    <?php foreach (['general','performance','attendance','technical','behavior','recommendation'] as $cat) { ?>
                    <option value="<?= e($cat) ?>" <?= old('category', 'general') === $cat ? 'selected' : '' ?>><?= e(ucfirst($cat)) ?></option>
                    <?php } ?>
                </select></div>
            <div class="sm:col-span-2"><label class="label">Comment <span class="text-red-500">*</span></label>
                <textarea name="comment" rows="4" required class="input"><?= e(old('comment')) ?></textarea></div>
            <div><label class="label">Visibility</label>
                <select name="visibility" class="input">
                    <?php foreach (['private','manager','admin','public'] as $v) { ?>
                    <option value="<?= e($v) ?>" <?= old('visibility', 'manager') === $v ? 'selected' : '' ?>><?= e(ucfirst($v)) ?></option>
                    <?php } ?>
                </select></div>
        </div>
        <div class="flex items-center justify-end gap-3">
            <a href="<?= e(url('comments')) ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save Comment</button>
        </div>
    </form>
</div>