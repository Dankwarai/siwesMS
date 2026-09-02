<?php
/** @var array|null $row @var array $students @var array $subjects */
$allModules = \App\Database::fetchAll('SELECT id, name, subject_id FROM modules WHERE deleted_at IS NULL ORDER BY subject_id, sort_order');
$allTopics  = \App\Database::fetchAll('SELECT id, name, module_id FROM topics WHERE deleted_at IS NULL ORDER BY module_id, sort_order');
?>
<div class="mx-auto max-w-3xl">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy"><?= $row ? 'Edit Progress' : 'Record Progress' ?></h1>
            <p class="text-sm text-slate-500"><?= $row ? 'Update student progress entry.' : 'Log a student\'s progress on the curriculum.' ?></p>
        </div>
        <a href="<?= e(url('progress')) ?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>

    <form method="POST"
          action="<?= $row ? e(url('progress/' . $row['id'] . '/update')) : e(url('progress/record')) ?>" class="card space-y-5">
        <?= csrf_field() ?>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Student <span class="text-red-500">*</span></label>
                <select name="student_id" required class="input" data-select="student">
                    <option value="">— Select student —</option>
                    <?php foreach ($students as $st) { ?>
                    <option value="<?= (int) $st['id'] ?>" <?= (int) old('student_id', $row['student_id'] ?? 0) === (int) $st['id'] ? 'selected' : '' ?>><?= e($st['student_id'] . ' — ' . $st['first_name'] . ' ' . $st['last_name']) ?></option>
                    <?php } ?>
                </select></div>
            <div><label class="label">Date</label>
                <input type="date" name="progress_date" value="<?= e(old('progress_date', $row['progress_date'] ?? date('Y-m-d'))) ?>" class="input"></div>
            <div><label class="label">Subject <span class="text-red-500">*</span></label>
                <select name="subject_id" id="subject-select" required class="input">
                    <option value="">— Select subject —</option>
                    <?php foreach ($subjects as $s) { ?>
                    <option value="<?= (int) $s['id'] ?>" <?= (int) old('subject_id', $row['subject_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?> data-subject="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option>
                    <?php } ?>
                </select></div>
            <div><label class="label">Module</label>
                <select name="module_id" id="module-select" class="input">
                    <option value="">— None —</option>
                    <?php foreach ($allModules as $m) { ?>
                    <option value="<?= (int) $m['id'] ?>" <?= (int) old('module_id', $row['module_id'] ?? 0) === (int) $m['id'] ? 'selected' : '' ?> data-subject="<?= (int) $m['subject_id'] ?>"><?= e($m['name']) ?></option>
                    <?php } ?>
                </select></div>
            <div><label class="label">Topic <span class="text-red-500">*</span></label>
                <select name="topic_id" id="topic-select" required class="input">
                    <option value="">— Select topic —</option>
                    <?php foreach ($allTopics as $t) { ?>
                    <option value="<?= (int) $t['id'] ?>" <?= (int) old('topic_id', $row['topic_id'] ?? 0) === (int) $t['id'] ? 'selected' : '' ?> data-module="<?= (int) $t['module_id'] ?>"><?= e($t['name']) ?></option>
                    <?php } ?>
                </select></div>
            <div><label class="label">Week</label>
                <input type="number" name="week" min="1" max="52" value="<?= e(old('week', $row['week'] ?? '')) ?>" class="input"></div>
            <div><label class="label">Status</label>
                <select name="progress_status" class="input">
                    <?php foreach (['not_started','in_progress','completed','needs_improvement'] as $st) { ?>
                    <option value="<?= e($st) ?>" <?= old('progress_status', $row['progress_status'] ?? 'in_progress') === $st ? 'selected' : '' ?>><?= e(ucwords(str_replace('_',' ',$st))) ?></option>
                    <?php } ?>
                </select></div>
            <div><label class="label">Score (%)</label>
                <input type="number" name="score" min="0" max="100" value="<?= e(old('score', $row['score'] ?? '')) ?>" class="input"></div>
            <div class="sm:col-span-2"><label class="label">Manager Comment</label>
                <textarea name="manager_comment" rows="2" class="input"><?= e(old('manager_comment', $row['manager_comment'] ?? '')) ?></textarea></div>
        </div>
        <div class="flex items-center justify-end gap-3">
            <a href="<?= e(url('progress')) ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save Progress</button>
        </div>
    </form>
</div>

<script>
(function () {
    var subjectSel = document.getElementById('subject-select');
    var moduleSel = document.getElementById('module-select');
    var topicSel = document.getElementById('topic-select');
    function filterOptions(sel, attr, value) {
        Array.prototype.forEach.call(sel.options, function (opt) {
            if (opt.value === '' || opt.getAttribute(attr) === null) return;
            opt.disabled = opt.getAttribute(attr) != value;
        });
    }
    subjectSel.addEventListener('change', function () {
        var val = subjectSel.value;
        moduleSel.value = '';
        topicSel.value = '';
        filterOptions(moduleSel, 'data-subject', val);
        filterOptions(topicSel, 'data-module', null);
    });
    moduleSel.addEventListener('change', function () {
        var val = moduleSel.value;
        topicSel.value = '';
        filterOptions(topicSel, 'data-module', val);
    });
    filterOptions(moduleSel, 'data-subject', subjectSel.value);
})();
</script>