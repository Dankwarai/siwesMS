<?php /** @var array $students */ ?>
<div class="mx-auto max-w-2xl">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Issue Certificate</h1>
            <p class="text-sm text-slate-500">Award a completion certificate to a student.</p>
        </div>
        <a href="<?= e(url('certificates')) ?>" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>

    <form method="POST" action="<?= e(url('certificates')) ?>" class="card space-y-5">
        <?= csrf_field() ?>
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="label">Student <span class="text-red-500">*</span></label>
                <select name="student_id" required class="input">
                    <option value="">— Select student —</option>
                    <?php foreach ($students as $st) { ?>
                    <option value="<?= (int) $st['id'] ?>" <?= $st['blocked'] ? 'disabled' : ((int)($_GET['student_id'] ?? 0) === (int)$st['id'] ? 'selected' : '') ?>><?= e($st['student_id'] . ' — ' . $st['first_name'] . ' ' . $st['last_name'] . ($st['blocked'] ? ' — ' . $st['blocked'] : '')) ?></option>
                    <?php } ?>
                </select></div>
            <div><label class="label">Issue Date</label>
                <input type="date" required max="<?= date('Y-m-d') ?>" name="issue_date" value="<?= e(date('Y-m-d')) ?>" class="input"></div>
        </div>
        <div class="rounded-xl bg-amber-50 px-4 py-3 text-xs text-amber-700"><i class="fa-solid fa-circle-info mr-1"></i>Only completed placements with valid dates are eligible. Review attendance, assessment results and supervisor sign-off before issuing. Issued files are saved permanently.</div>
        <div class="flex items-center justify-end gap-3">
            <a href="<?= e(url('certificates')) ?>" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-award"></i> Issue Certificate</button>
        </div>
    </form>
</div>