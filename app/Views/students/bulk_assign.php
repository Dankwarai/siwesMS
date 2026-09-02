<?php /** @var array $students @var array $managers @var array $batches */ ?>
<div class="space-y-5">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Bulk Assign Students</h1>
            <p class="text-sm text-slate-500">Assign multiple students to a manager and/or batch at once.</p>
        </div>
        <a href="<?= e(url('students')) ?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>

    <form method="POST" action="<?= e(url('students/assign/bulk')) ?>" class="space-y-5" id="bulk-form">
        <?= csrf_field() ?>
        <div class="card grid gap-4 md:grid-cols-2">
            <div>
                <label class="label" for="primary_manager_id">Assign to Manager</label>
                <select id="primary_manager_id" name="primary_manager_id" class="input">
                    <option value="">— Skip —</option>
                    <?php foreach ($managers as $m) { ?>
                    <option value="<?= (int) $m['id'] ?>"><?= e($m['full_name']) ?> (<?= (int) $m['max_students'] ?> max)</option>
                    <?php } ?>
                </select>
            </div>
            <div>
                <label class="label" for="batch_id">Assign to Batch</label>
                <select id="batch_id" name="batch_id" class="input">
                    <option value="">— Skip —</option>
                    <?php foreach ($batches as $b) { ?>
                    <option value="<?= (int) $b['id'] ?>"><?= e($b['name']) ?></option>
                    <?php } ?>
                </select>
            </div>
        </div>

        <div class="card p-0">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <h2 class="font-bold text-navy">Select Students</h2>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" id="select-all" class="rounded accent-brand"> Select all
                </label>
            </div>
            <div class="max-h-96 overflow-y-auto">
                <table class="table">
                    <thead><tr><th></th><th>Student</th><th>Current Manager</th><th>Batch</th></tr></thead>
                    <tbody>
                    <?php foreach ($students as $s) {
                        $mgrName = '';
                        foreach ($managers as $m) { if ((int) $m['id'] === (int) $s['primary_manager_id']) { $mgrName = $m['full_name']; break; } }
                        $batchName = '';
                        foreach ($batches as $b) { if ((int) $b['id'] === (int) $s['batch_id']) { $batchName = $b['name']; break; } }
                    ?>
                    <tr>
                        <td><input type="checkbox" name="student_ids[]" value="<?= (int) $s['id'] ?>" class="bulk-check rounded accent-brand"></td>
                        <td><span class="font-semibold text-navy"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></span><span class="block text-xs text-slate-400"><?= e($s['student_id']) ?></span></td>
                        <td class="text-slate-600"><?= e($mgrName ?: '—') ?></td>
                        <td class="text-slate-600"><?= e($batchName ?: '—') ?></td>
                    </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3">
            <span id="selected-count" class="text-sm text-slate-500">0 students selected</span>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-user-check"></i> Assign Selected</button>
        </div>
    </form>
</div>

<script>
(function () {
    var checks = document.querySelectorAll('.bulk-check');
    var all = document.getElementById('select-all');
    var count = document.getElementById('selected-count');
    function update() {
        var n = document.querySelectorAll('.bulk-check:checked').length;
        count.textContent = n + ' student' + (n === 1 ? '' : 's') + ' selected';
        if (all) all.checked = checks.length > 0 && n === checks.length;
    }
    checks.forEach(function (c) { c.addEventListener('change', update); });
    if (all) all.addEventListener('change', function () { checks.forEach(function (c) { c.checked = all.checked; }); update(); });
    document.getElementById('bulk-form').addEventListener('submit', function (e) {
        var n = document.querySelectorAll('.bulk-check:checked').length;
        if (n === 0) { e.preventDefault(); Swal.fire({ icon: 'warning', title: 'No students selected', text: 'Please select at least one student.' }); }
    });
})();
</script>