<?php /** @var array $batches @var int $batchId @var string $date @var array $students @var array $recorded existing rows for the date, keyed by student */ ?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Record Attendance</h1>
            <p class="text-sm text-slate-500">Mark daily presence for a batch.</p>
        </div>
        <a href="<?= e(url('attendance')) ?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>

    <form method="GET" action="<?= e(url('attendance/record')) ?>" class="card flex flex-wrap items-end gap-3">
        <div><label class="label">Batch</label>
        <select name="batch_id" required class="input">
            <option value="">— Select batch —</option>
            <?php foreach ($batches as $b) { ?>
            <option value="<?= (int) $b['id'] ?>" <?= $batchId === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
            <?php } ?>
        </select></div>
        <div><label class="label">Date</label>
        <input type="date" name="date" value="<?= e($date) ?>" max="<?= e(date('Y-m-d')) ?>" class="input"></div>
        <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-magnifying-glass"></i> Load Students</button>
    </form>

    <?php if ($students) { ?>
    <form method="POST" action="<?= e(url('attendance/record')) ?>" class="card p-0 overflow-hidden">
        <?= csrf_field() ?>
        <input type="hidden" name="batch_id" value="<?= $batchId ?>">
        <input type="hidden" name="date" value="<?= e($date) ?>">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <div>
                <h2 class="font-bold text-navy"><?= count($students) ?> students</h2>
                <p class="text-xs text-slate-500"><?= e(fmt_date($date)) ?></p>
            </div>
            <span class="text-xs text-slate-400">Select a status for each student</span>
        </div>
        <div class="table-wrap rounded-b-2xl" style="--tw-ring-width:0">
            <table class="table">
                <thead><tr><th>Student</th><th>Status</th><th>Time In</th><th>Time Out</th><th>Comment</th></tr></thead>
                <tbody>
                <?php foreach ($students as $st) {
                    $row = $recorded[$st['id']] ?? null;
                    $timeIn = $row ? substr((string) $row['time_in'], 0, 5) : \App\Models\Setting::get('training.default_start_time', '09:00');
                    $timeOut = $row ? substr((string) $row['time_out'], 0, 5) : \App\Models\Setting::get('training.default_end_time', '13:00');
                ?>
                <tr>
                    <td><span class="font-semibold text-navy"><?= e($st['first_name'] . ' ' . $st['last_name']) ?></span><span class="block text-xs text-slate-400"><?= e($st['student_id']) ?></span></td>
                    <td>
                        <div class="flex flex-wrap gap-1.5">
                            <?php foreach (['present','late','absent','excused'] as $stt) { ?>
                            <label class="chip-check">
                                <input type="radio" name="status[<?= (int) $st['id'] ?>]" value="<?= e($stt) ?>" <?= $stt === ($row['status'] ?? 'present') ? 'checked' : '' ?>>
                                <span class="text-xs"><?= e(ucfirst($stt)) ?></span>
                            </label>
                            <?php } ?>
                        </div>
                    </td>
                    <td><input type="time" name="time_in[<?= (int) $st['id'] ?>]" class="input w-28" value="<?= e($timeIn) ?>"></td>
                    <td><input type="time" name="time_out[<?= (int) $st['id'] ?>]" class="input w-28" value="<?= e($timeOut) ?>"></td>
                    <td><input name="comment[<?= (int) $st['id'] ?>]" class="input w-40" placeholder="Note" value="<?= e($row['comment'] ?? '') ?>"></td>
                </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4 text-right">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-clipboard-check"></i> Save Attendance</button>
        </div>
    </form>
    <?php } else { ?>
    <div class="card empty-state"><div class="stat-icon bg-slate-100 text-slate-400"><i class="fa-solid fa-users"></i></div><p class="mt-3 text-sm text-slate-500">Select a batch and date, then load students to begin.</p></div>
    <?php } ?>
</div>