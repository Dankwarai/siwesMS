<?php /** @var array $assessment @var array $results */ ?>
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-navy"><?= e($assessment['title']) ?></h1>
            <p class="text-sm text-slate-500">
                <span class="badge bg-brand-50 text-brand"><?= e(ucwords(str_replace('_',' ',$assessment['assessment_type']))) ?></span>
                <?= e($assessment['subject_name']) ?> • Max <?= e((string) $assessment['max_score']) ?> • Pass <?= e((string) $assessment['pass_score']) ?>
            </p>
        </div>
        <div class="flex gap-2">
            <?php if (can('assessments.score')) { ?>
            <a href="<?= e(url('assessments/' . $assessment['id'] . '/score')) ?>" class="btn btn-primary btn-sm"><i class="fa-solid fa-gavel"></i> Enter Scores</a>
            <?php } ?>
            <?php if (can('assessments.edit')) { ?>
            <a href="<?= e(url('assessments/' . $assessment['id'] . '/edit')) ?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-pen"></i> Edit</a>
            <?php } ?>
            <a href="<?= e(url('assessments')) ?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card text-center"><p class="text-2xl font-extrabold text-brand"><?= count($results) ?></p><p class="text-xs font-semibold text-slate-500">Results</p></div>
        <?php $passed = count(array_filter($results, fn($r) => (float) $r['percentage'] >= (float) $assessment['pass_score'])); ?>
        <div class="card text-center"><p class="text-2xl font-extrabold text-green-600"><?= $passed ?></p><p class="text-xs font-semibold text-slate-500">Passed</p></div>
        <div class="card text-center"><p class="text-2xl font-extrabold text-red-600"><?= count($results) - $passed ?></p><p class="text-xs font-semibold text-slate-500">Failed</p></div>
        <?php $avg = $results ? round(array_sum(array_column($results, 'percentage')) / count($results)) : 0; ?>
        <div class="card text-center"><p class="text-2xl font-extrabold text-navy"><?= $avg ?>%</p><p class="text-xs font-semibold text-slate-500">Average</p></div>
    </div>

    <?php if ($assessment['description']) { ?>
    <p class="card text-sm text-slate-600"><?= e($assessment['description']) ?></p>
    <?php } ?>

    <div class="card p-0">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-bold text-navy">Results (<?= count($results) ?>)</h2></div>
        <?php if (!$results) { ?>
        <div class="empty-state"><p class="text-sm text-slate-500">No results yet. Enter scores to grade students.</p></div>
        <?php } else { ?>
        <div class="table-wrap rounded-b-2xl" style="--tw-ring-width:0">
            <table class="table">
                <thead><tr><th>Student</th><th>Score</th><th>Percentage</th><th>Grade</th><th>Result</th><th class="text-right">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($results as $r) { ?>
                <tr>
                    <td><a href="<?= e(url('students/' . $r['student_pk'])) ?>" class="font-semibold text-navy hover:text-brand"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></a><span class="block text-xs text-slate-400"><?= e($r['student_id']) ?></span></td>
                    <td class="font-bold text-navy"><?= e((string) $r['score']) ?> / <?= e((string) $assessment['max_score']) ?></td>
                    <td class="text-slate-600"><?= e((string) $r['percentage']) ?>%</td>
                    <td><span class="badge bg-violet-100 text-violet-700"><?= e($r['grade']) ?></span></td>
                    <td><span class="badge <?= (float) $r['percentage'] >= (float) $assessment['pass_score'] ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>"><?= (float) $r['percentage'] >= (float) $assessment['pass_score'] ? 'Pass' : 'Fail' ?></span></td>
                    <td>
                        <div class="flex items-center justify-end gap-1">
                            <?php if (can('assessments.score')) { ?>
                            <form method="POST" action="<?= e(url('assessments/results/' . $r['id'] . '/delete')) ?>" data-confirm="Delete this result?" class="inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="rounded-lg p-2 text-slate-500 hover:bg-red-50 hover:text-red-600" title="Delete" aria-label="Delete"><i class="fa-solid fa-trash"></i></button>
                            </form>
                            <?php } ?>
                        </div>
                    </td>
                </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php } ?>
    </div>
</div>