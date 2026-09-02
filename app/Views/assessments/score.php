<?php /** @var array $assessment @var array $students */ ?>
<div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy">Score: <?= e($assessment['title']) ?></h1>
            <p class="text-sm text-slate-500"><?= e($assessment['subject_name']) ?> • Max <?= e((string) $assessment['max_score']) ?></p>
        </div>
        <a href="<?= e(url('assessments/' . $assessment['id'])) ?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
    </div>

    <form method="POST" action="<?= e(url('assessments/' . $assessment['id'] . '/score')) ?>" class="card p-0 overflow-hidden">
        <?= csrf_field() ?>
        <div class="border-b border-slate-100 px-5 py-4 flex items-center justify-between">
            <h2 class="font-bold text-navy">Student Scores</h2>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-save"></i> Save Scores</button>
        </div>
        <div class="table-wrap rounded-b-2xl" style="--tw-ring-width:0">
            <table class="table">
                <thead><tr><th>Student</th><th>Score (max <?= e((string) $assessment['max_score']) ?>)</th><th>Comment</th></tr></thead>
                <tbody>
                <?php foreach ($students as $st) { ?>
                <?php $existing = \App\Database::fetch('SELECT * FROM assessment_results WHERE assessment_id = ? AND student_id = ?', [(int) $assessment['id'], (int) $st['id']]); ?>
                <tr>
                    <td><a href="<?= e(url('students/' . $st['id'])) ?>" class="font-semibold text-navy hover:text-brand"><?= e($st['first_name'] . ' ' . $st['last_name']) ?></a><span class="block text-xs text-slate-400"><?= e($st['student_id']) ?></span></td>
                    <td>
                        <input type="number" name="score[<?= (int) $st['id'] ?>]" min="0" max="<?= (float) $assessment['max_score'] ?>" step="0.5"
                               value="<?= $existing ? e((string) $existing['score']) : '' ?>" class="input w-32"
                               placeholder="<?= $existing ? 'Scored' : '—' ?>">
                        <?php if ($existing) { ?><span class="ml-2 text-xs text-slate-400"><?= e((string) $existing['percentage']) ?>% • <?= e($existing['grade']) ?></span><?php } ?>
                    </td>
                    <td><input name="comment[<?= (int) $st['id'] ?>]" class="input w-full" value="<?= $existing ? e($existing['comment'] ?? '') : '' ?>" placeholder="Note"></td>
                </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4 text-right">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save Scores</button>
        </div>
    </form>
</div>