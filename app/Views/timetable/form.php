<?php
/** @var array|null $entry @var array $batches @var array $subjects @var array $trainingTypes @var array $days */
$allModules = \App\Database::fetchAll('SELECT m.id, m.name, m.subject_id FROM modules m WHERE m.deleted_at IS NULL ORDER BY m.subject_id, m.sort_order');
$allTopics  = \App\Database::fetchAll('SELECT t.id, t.name, t.module_id FROM topics t WHERE t.deleted_at IS NULL ORDER BY t.module_id, t.sort_order');
$managers = \App\Database::fetchAll('SELECT id, full_name FROM managers WHERE deleted_at IS NULL ORDER BY full_name');
$selected = $entry ?? [];
?>
<div class="mx-auto max-w-3xl">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy"><?= $entry ? 'Edit Session' : 'Add Session' ?></h1>
            <p class="text-sm text-slate-500"><?= $entry ? 'Update this timetable session.' : 'Schedule a training session on the weekly timetable.' ?></p>
        </div>
        <a href="<?= e(url('timetable')) ?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>

    <form method="POST"
          action="<?= $entry ? e(url('timetable/' . $entry['id'] . '/update')) : e(url('timetable')) ?>" class="card space-y-5">
        <?= csrf_field() ?>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Batch <span class="text-red-500">*</span></label>
                <select name="batch_id" required class="input">
                    <option value="">— Select batch —</option>
                    <?php foreach ($batches as $b) { ?>
                    <option value="<?= (int) $b['id'] ?>" <?= old('batch_id', $selected['batch_id'] ?? '') == $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
                    <?php } ?>
                </select></div>
            <div><label class="label">Week <span class="text-red-500">*</span></label>
                <input type="number" name="week" min="1" max="52" required value="<?= e(old('week', $selected['week'] ?? 1)) ?>" class="input"></div>
            <div><label class="label">Day <span class="text-red-500">*</span></label>
                <select name="day" required class="input">
                    <?php foreach ($days as $d) { ?>
                    <option value="<?= e($d) ?>" <?= old('day', $selected['day'] ?? '') === $d ? 'selected' : '' ?>><?= e($d) ?></option>
                    <?php } ?>
                </select></div>
            <div><label class="label">Training Type</label>
                <select name="training_type" class="input">
                    <?php foreach ($trainingTypes as $t) { ?>
                    <option value="<?= e($t) ?>" <?= old('training_type', $selected['training_type'] ?? 'lecture') === $t ? 'selected' : '' ?>><?= e(ucwords(str_replace('/',' / ', $t))) ?></option>
                    <?php } ?>
                </select></div>
            <div><label class="label">Start Time <span class="text-red-500">*</span></label>
                <input type="time" name="start_time" required value="<?= e(old('start_time', $selected['start_time'] ?? '')) ?>" class="input"></div>
            <div><label class="label">End Time <span class="text-red-500">*</span></label>
                <input type="time" name="end_time" required value="<?= e(old('end_time', $selected['end_time'] ?? '')) ?>" class="input"></div>
            <div class="sm:col-span-2"><label class="label">Subject <span class="text-red-500">*</span></label>
                <select name="subject_id" id="subject-select" required class="input">
                    <option value="">— Select subject —</option>
                    <?php foreach ($subjects as $s) { ?>
                    <option value="<?= (int) $s['id'] ?>" <?= (int) old('subject_id', $selected['subject_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?> data-subject="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option>
                    <?php } ?>
                </select></div>
            <div><label class="label">Module</label>
                <select name="module_id" id="module-select" class="input">
                    <option value="">— None —</option>
                    <?php foreach ($allModules as $m) { ?>
                    <option value="<?= (int) $m['id'] ?>" <?= (int) old('module_id', $selected['module_id'] ?? 0) === (int) $m['id'] ? 'selected' : '' ?> data-subject="<?= (int) $m['subject_id'] ?>"><?= e($m['name']) ?></option>
                    <?php } ?>
                </select></div>
            <div><label class="label">Topic</label>
                <select name="topic_id" id="topic-select" class="input">
                    <option value="">— None —</option>
                    <?php foreach ($allTopics as $t) { ?>
                    <option value="<?= (int) $t['id'] ?>" <?= (int) old('topic_id', $selected['topic_id'] ?? 0) === (int) $t['id'] ? 'selected' : '' ?> data-module="<?= (int) $t['module_id'] ?>"><?= e($t['name']) ?></option>
                    <?php } ?>
                </select></div>
            <?php if (!has_role('manager') || is_admin()) { ?>
            <div><label class="label">Manager</label>
                <select name="manager_id" class="input">
                    <option value="">— None —</option>
                    <?php foreach ($managers as $mg) { ?>
                    <option value="<?= (int) $mg['id'] ?>" <?= (int) old('manager_id', $selected['manager_id'] ?? 0) === (int) $mg['id'] ? 'selected' : '' ?>><?= e($mg['full_name']) ?></option>
                    <?php } ?>
                </select></div>
            <?php } else { ?>
            <input type="hidden" name="manager_id" value="">
            <?php } ?>
            <div><label class="label">Status</label>
                <select name="status" class="input">
                    <?php foreach (['scheduled','completed','cancelled'] as $st) { ?>
                    <option value="<?= e($st) ?>" <?= old('status', $selected['status'] ?? 'scheduled') === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
                    <?php } ?>
                </select></div>
            <div class="sm:col-span-2"><label class="label">Description</label>
                <textarea name="description" rows="2" class="input"><?= e(old('description', $selected['description'] ?? '')) ?></textarea></div>
        </div>
        <div class="flex items-center justify-end gap-3">
            <a href="<?= e(url('timetable')) ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save Session</button>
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