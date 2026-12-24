<?php /** @var array $row */ ?>
<div class="mx-auto max-w-2xl">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Edit Attendance</h1>
            <p class="text-sm text-slate-500"><?= e($row['first_name'] . ' ' . $row['last_name']) ?> • <?= e($row['student_code']) ?> • <?= e(fmt_date($row['attendance_date'])) ?></p>
        </div>
        <a href="<?= e(url('attendance')) ?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>
    <form method="POST" action="<?= e(url('attendance/' . $row['id'] . '/update')) ?>" class="card space-y-5">
        <?= csrf_field() ?>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Status</label>
                <select name="status" class="input">
                    <?php foreach (['present','absent','late','excused'] as $st) { ?>
                    <option value="<?= e($st) ?>" <?= $row['status'] === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
                    <?php } ?>
                </select></div>
            <div><label class="label">Total Hours</label><p class="mt-2 text-sm text-slate-500"><?= e((string) ($row['total_hours'] ?? '—')) ?></p></div>
            <div><label class="label">Time In</label><input type="time" name="time_in" value="<?= e($row['time_in'] ? substr($row['time_in'],0,5) : '') ?>" class="input"></div>
            <div><label class="label">Time Out</label><input type="time" name="time_out" value="<?= e($row['time_out'] ? substr($row['time_out'],0,5) : '') ?>" class="input"></div>
            <div class="sm:col-span-2"><label class="label">Comment</label><textarea name="comment" rows="2" class="input"><?= e($row['comment'] ?? '') ?></textarea></div>
        </div>
        <div class="flex items-center justify-end gap-3">
            <a href="<?= e(url('attendance')) ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save Changes</button>
        </div>
    </form>
</div>