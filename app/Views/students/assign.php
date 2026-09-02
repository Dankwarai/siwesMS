<?php /** @var array $student @var array $managers @var array $instructors @var array $batches */ ?>
<div class="mx-auto max-w-2xl">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Assign Manager & Batch</h1>
            <p class="text-sm text-slate-500"><?= e($student['first_name'] . ' ' . $student['last_name']) ?> — <?= e($student['student_id']) ?></p>
        </div>
        <a href="<?= e(url('students/' . $student['id'])) ?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>

    <form method="POST" action="<?= e(url('students/' . $student['id'] . '/assign')) ?>" class="card space-y-5">
        <?= csrf_field() ?>
        <div class="flex items-center gap-3 rounded-2xl bg-brand-50 p-4">
            <i class="fa-solid fa-circle-info text-brand"></i>
            <p class="text-sm text-brand-700">A manager can only see students assigned to them.</p>
        </div>

        <div>
            <label class="label" for="primary_manager_id">Primary Manager</label>
            <select id="primary_manager_id" name="primary_manager_id" class="input">
                <option value="">— None —</option>
                <?php foreach ($managers as $m) { ?>
                <option value="<?= (int) $m['id'] ?>" <?= (int) $m['id'] === (int) $student['primary_manager_id'] ? 'selected' : '' ?>>
                    <?= e($m['full_name']) ?> (<?= e($m['specialization']) ?>)
                    <?php if ((\App\Models\Manager::assignedStudentCount((int) $m['id'])) >= (int) $m['max_students']) { ?>
                        — ⚠ At capacity
                    <?php } ?>
                </option>
                <?php } ?>
            </select>
        </div>

        <div>
            <label class="label" for="secondary_instructor_id">Secondary Instructor</label>
            <select id="secondary_instructor_id" name="secondary_instructor_id" class="input">
                <option value="">— None —</option>
                <?php foreach ($instructors as $ins) { ?>
                <option value="<?= (int) $ins['id'] ?>" <?= (int) $ins['id'] === (int) $student['secondary_instructor_id'] ? 'selected' : '' ?>><?= e($ins['full_name']) ?></option>
                <?php } ?>
            </select>
        </div>

        <div>
            <label class="label" for="batch_id">Batch</label>
            <select id="batch_id" name="batch_id" class="input">
                <option value="">— None —</option>
                <?php foreach ($batches as $b) { ?>
                <option value="<?= (int) $b['id'] ?>" <?= (int) $b['id'] === (int) $student['batch_id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
                <?php } ?>
            </select>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="<?= e(url('students/' . $student['id'])) ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-user-check"></i> Update Assignment</button>
        </div>
    </form>
</div>